<?php

namespace App\Helpers;

use App\Models\MarketplaceSubscription;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Cache;

/**
 * Subscription Helper
 *
 * Provides utility functions for subscription and plan management.
 */
class SubscriptionHelper
{
    /**
     * Check if a user has an active subscription for a given role.
     */
    public static function hasActiveSubscription(User $user, string $role, ?string $tenantId = null): bool
    {
        $subscriptionService = app(SubscriptionService::class);

        return $subscriptionService->getActiveSubscription($user, $role, $tenantId) !== null;
    }

    /**
     * Get the remaining limit for creating properties.
     */
    public static function getPropertyLimit(User $user, string $role = 'seller', ?string $tenantId = null): int
    {
        $subscriptionService = app(SubscriptionService::class);

        return $subscriptionService->getRemainingLimit($user, $role, 'properties', $tenantId);
    }

    /**
     * Get the remaining limit for creating services.
     */
    public static function getServiceLimit(User $user, string $role = 'vendor', ?string $tenantId = null): int
    {
        $subscriptionService = app(SubscriptionService::class);

        return $subscriptionService->getRemainingLimit($user, $role, 'services', $tenantId);
    }

    /**
     * Check if a user can create a property based on their plan.
     */
    public static function canCreateProperty(User $user, ?string $tenantId = null): bool
    {
        $subscriptionService = app(SubscriptionService::class);

        return $subscriptionService->canCreateProperty($user, 'seller', $tenantId);
    }

    /**
     * Check if a user can create a service based on their plan.
     */
    public static function canCreateService(User $user, ?string $tenantId = null): bool
    {
        $subscriptionService = app(SubscriptionService::class);

        return $subscriptionService->canCreateService($user, 'vendor', $tenantId);
    }

    /**
     * Get all feature limits for a user in a specific role.
     */
    public static function getFeatureLimits(User $user, string $role, ?string $tenantId = null): array
    {
        $subscriptionService = app(SubscriptionService::class);

        return $subscriptionService->getUserFeatureLimits($user, $role, $tenantId);
    }

    /**
     * Get the days remaining until subscription expires.
     */
    public static function getDaysUntilExpiry(User $user, string $role, ?string $tenantId = null): ?int
    {
        $subscriptionService = app(SubscriptionService::class);
        $subscription = $subscriptionService->getActiveSubscription($user, $role, $tenantId);

        if (!$subscription || !$subscription->ends_at) {
            return null;
        }

        $daysRemaining = $subscription->ends_at->diffInDays(now());

        return $daysRemaining >= 0 ? $daysRemaining : null;
    }

    /**
     * Get the active subscription for a user and role.
     */
    public static function getActiveSubscription(User $user, string $role, ?string $tenantId = null): ?MarketplaceSubscription
    {
        $subscriptionService = app(SubscriptionService::class);

        return $subscriptionService->getActiveSubscription($user, $role, $tenantId);
    }

    /**
     * Check if a subscription has expired.
     */
    public static function isSubscriptionExpired(User $user, string $role, ?string $tenantId = null): bool
    {
        $subscriptionService = app(SubscriptionService::class);
        $subscription = $subscriptionService->getActiveSubscription($user, $role, $tenantId);

        if (!$subscription) {
            return true; // No active subscription = expired
        }

        return $subscriptionService->hasSubscriptionExpired($subscription);
    }

    /**
     * Get formatted subscription status message.
     */
    public static function getSubscriptionStatusMessage(User $user, string $role, ?string $tenantId = null): string
    {
        $subscriptionService = app(SubscriptionService::class);
        $subscription = $subscriptionService->getActiveSubscription($user, $role, $tenantId);

        if (!$subscription) {
            return 'No active subscription. Please upgrade to a paid plan.';
        }

        $daysRemaining = $subscription->ends_at?->diffInDays(now());

        if ($daysRemaining <= 0) {
            return 'Your subscription has expired. Please upgrade to continue.';
        }

        if ($daysRemaining <= 7) {
            return "Your subscription expires in {$daysRemaining} day(s).";
        }

        return "Your subscription is active until " . $subscription->ends_at->format('M d, Y');
    }

    /**
     * Get max items allowed to view for buyers (used in queries).
     */
    public static function getMaxViewableItems(User $user, string $itemType = 'properties', ?string $tenantId = null): ?int
    {
        $subscriptionService = app(SubscriptionService::class);
        $limits = $subscriptionService->getUserFeatureLimits($user, 'buyer', $tenantId);

        if (!$limits['is_active']) {
            return 0;
        }

        $maxLimit = $itemType === 'properties' ? $limits['max_properties'] : $limits['max_services'];

        return $maxLimit ?: null; // null means unlimited
    }
}
