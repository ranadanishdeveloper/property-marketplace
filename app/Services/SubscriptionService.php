<?php

namespace App\Services;

use App\Models\MarketplacePackage;
use App\Models\MarketplaceSubscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    /**
     * Get or create a free subscription for a user based on their role.
     * Returns the subscription if successful, null if package not found.
     */
    public function activateFreePlan(User $user, string $role, ?string $tenantId = null): ?MarketplaceSubscription
    {
        // Map role names to preferred free package names
        $freePackageMap = [
            'buyer' => 'Free Buyer',
            'seller' => 'Free Seller',
            'vendor' => 'Free Vendor',
        ];

        $packageName = $freePackageMap[$role] ?? null;

        // Try to find by name first
        $freePackage = MarketplacePackage::on('central')
            ->where('role', $role)
            ->where('is_free', true)
            ->where(function ($query) use ($packageName) {
                if ($packageName) {
                    $query->where('name', $packageName)
                          ->orWhere('name', 'LIKE', '%Free%');
                } else {
                    $query->where('name', 'LIKE', '%Free%');
                }
            })
            ->first();

        // If still not found, just take any free package for this role
        if (!$freePackage) {
            $freePackage = MarketplacePackage::on('central')
                ->where('role', $role)
                ->where('is_free', true)
                ->first();
        }

        if (!$freePackage) {
            return null;
        }

        // Check if ANY subscription already exists for this user and role to avoid duplicates
        // Note: We don't call getActiveSubscription here to avoid circular recursion
        $existingSubscription = MarketplaceSubscription::on('central')
            ->where('user_id', $user->id)
            ->where('role', $role)
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['active', 'past_due'])
            ->latest()
            ->first();

        if ($existingSubscription && $this->isSubscriptionActive($existingSubscription)) {
            return $existingSubscription;
        }

        // Create the free subscription (valid for 1 month)
        $subscription = MarketplaceSubscription::on('central')->create([
            'user_id' => $user->id,
            'tenant_id' => $tenantId,
            'package_id' => $freePackage->id,
            'role' => $role,
            'status' => 'active',
            'auto_renew' => false,
            'starts_at' => Carbon::now(),
            'ends_at' => Carbon::now()->addMonth(),
            'payment_method' => 'free',
            'currency' => strtoupper(config('stripe.currency', 'usd')),
        ]);

        return $subscription;
    }

    /**
     * Check if a subscription is active (not expired and status is active/past_due).
     */
    public function isSubscriptionActive(MarketplaceSubscription $subscription): bool
    {
        $isExpired = $subscription->ends_at && $subscription->ends_at->isPast();
        $isActiveStatus = in_array($subscription->status, ['active', 'past_due']);

        return !$isExpired && $isActiveStatus;
    }

    /**
     * Check if a subscription has expired.
     */
    public function hasSubscriptionExpired(MarketplaceSubscription $subscription): bool
    {
        return $subscription->ends_at && $subscription->ends_at->isPast();
    }

    /**
     * Get the active subscription for a user and role.
     */
    public function getActiveSubscription(User $user, string $role, ?string $tenantId = null): ?MarketplaceSubscription
    {
        $subscription = MarketplaceSubscription::on('central')
            ->where('user_id', $user->id)
            ->where('role', $role)
            ->where('tenant_id', $tenantId)
            ->active()
            ->latest()
            ->first();

        if ($subscription && $this->isSubscriptionActive($subscription)) {
            return $subscription;
        }

        // If no active subscription found, try to activate a free plan automatically
        // This handles legacy users or users who joined without a subscription record
        return $this->activateFreePlan($user, $role, $tenantId);
    }

    /**
     * Upgrade a subscription from one package to another.
     */
    public function upgradeSubscription(
        MarketplaceSubscription $currentSubscription,
        MarketplacePackage $newPackage,
        string $paymentMethod = 'stripe',
        ?string $stripeSubscriptionId = null
    ): MarketplaceSubscription {
        // Cancel the old subscription
        $currentSubscription->update([
            'status' => 'cancelled',
            'auto_renew' => false,
            'cancelled_at' => now(),
        ]);

        // Create a new subscription with the new package
        $newSubscription = MarketplaceSubscription::on('central')->create([
            'user_id' => $currentSubscription->user_id,
            'tenant_id' => $currentSubscription->tenant_id,
            'package_id' => $newPackage->id,
            'role' => $currentSubscription->role,
            'stripe_subscription_id' => $stripeSubscriptionId,
            'status' => 'active',
            'auto_renew' => $paymentMethod === 'stripe',
            'starts_at' => Carbon::now(),
            'ends_at' => $this->calculateSubscriptionEndDate($newPackage),
            'payment_method' => $paymentMethod,
            'currency' => strtoupper(config('stripe.currency', 'usd')),
        ]);

        return $newSubscription;
    }

    /**
     * Calculate the subscription end date based on the package interval.
     */
    public function calculateSubscriptionEndDate(MarketplacePackage $package): Carbon
    {
        return Carbon::now()->addMonth();
    }

    /**
     * Expire a subscription (set status to expired).
     */
    public function expireSubscription(MarketplaceSubscription $subscription): void
    {
        $subscription->update([
            'status' => 'expired',
            'auto_renew' => false,
        ]);
    }

    /**
     * Get the feature limits for a user based on their current subscription.
     */
    public function getUserFeatureLimits(User $user, string $role, ?string $tenantId = null): array
    {
        $subscription = $this->getActiveSubscription($user, $role, $tenantId);

        if (!$subscription) {
            return [
                'max_properties' => 0,
                'max_services' => 0,
                'is_active' => false,
            ];
        }

        $package = $subscription->package;

        return [
            'max_properties' => $package->max_properties,
            'max_services' => $package->max_services,
            'is_active' => true,
            'is_free' => $package->is_free,
            'expires_at' => $subscription->ends_at,
        ];
    }

    /**
     * Check if a user can create more properties/items based on their plan limit.
     * Returns true if they haven't exceeded their limit, false otherwise.
     */
    public function canCreateProperty(User $user, string $role, ?string $tenantId = null): bool
    {
        $limits = $this->getUserFeatureLimits($user, $role, $tenantId);

        if (!$limits['is_active']) {
            return false; // No active subscription
        }

        // If max_properties is 0, it's unlimited
        if ($limits['max_properties'] === 0) {
            return true;
        }

        // Count existing properties
        $currentCount = $this->getUserUsageCount($user, 'properties', $tenantId);

        return $currentCount < $limits['max_properties'];
    }

    /**
     * Check if a user can create more services based on their plan limit.
     */
    public function canCreateService(User $user, string $role, ?string $tenantId = null): bool
    {
        $limits = $this->getUserFeatureLimits($user, $role, $tenantId);

        if (!$limits['is_active']) {
            return false; // No active subscription
        }

        // If max_services is 0, it's unlimited
        if ($limits['max_services'] === 0) {
            return true;
        }

        // Count existing services
        $currentCount = $this->getUserUsageCount($user, 'services', $tenantId);

        return $currentCount < $limits['max_services'];
    }

    /**
     * Helper to get usage count for properties or services.
     */
    private function getUserUsageCount(User $user, string $type, ?string $tenantId = null): int
    {
        $currentTenantId = tenant('id');
        
        // If we are in the wrong context, switch (if tenantId provided)
        if ($tenantId && $tenantId !== $currentTenantId) {
            $tenant = \App\Models\Tenant::find($tenantId);
            if (!$tenant) return 0;
            
            return $tenant->run(function() use ($user, $type) {
                // Inside tenant context, the User might have a different ID but same email
                $tenantUser = \App\Models\User::where('email', $user->email)->first();
                if (!$tenantUser) return 0;
                return $this->getUserUsageCount($tenantUser, $type);
            });
        }

        if ($type === 'properties') {
            $seller = \App\Models\SellerProfile::where('user_id', $user->id)->first();
            return $seller ? $seller->properties()->count() : 0;
        }

        if ($type === 'services') {
            $vendor = \App\Models\VendorProfile::where('user_id', $user->id)->first();
            return $vendor ? $vendor->services()->count() : 0;
        }

        return 0;
    }

    /**
     * Check if a buyer can view properties/services based on their limit.
     */
    public function canViewItems(User $user, string $role, ?string $tenantId = null): bool
    {
        $limits = $this->getUserFeatureLimits($user, $role, $tenantId);

        if (!$limits['is_active']) {
            return false; // No active subscription
        }

        // If limits are 0 (unlimited), they can view
        if ($limits['max_properties'] === 0 && $limits['max_services'] === 0) {
            return true;
        }

        // For free plan buyers, they can view items up to their limits
        return true; // We'll handle the filtering at the query level
    }

    /**
     * Get remaining count for a user's limit.
     */
    public function getRemainingLimit(User $user, string $role, string $limitType = 'properties', ?string $tenantId = null): int
    {
        $limits = $this->getUserFeatureLimits($user, $role, $tenantId);

        if (!$limits['is_active']) {
            return 0;
        }

        $maxLimit = $limitType === 'properties' ? $limits['max_properties'] : $limits['max_services'];

        // If unlimited, return a large number
        if ($maxLimit === 0) {
            return PHP_INT_MAX;
        }

        $currentCount = $this->getUserUsageCount($user, $limitType, $tenantId);

        return max(0, $maxLimit - $currentCount);
    }
}
