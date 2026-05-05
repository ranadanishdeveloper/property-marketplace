<?php

namespace App\Traits;

use App\Helpers\SubscriptionHelper;
use Illuminate\Http\JsonResponse;

/**
 * Subscription Enforcement Trait
 *
 * Use this trait in controllers to enforce subscription feature limits.
 */
trait EnforceSubscriptionLimits
{
    /**
     * Check if the current user can create a property.
     * Returns an error response if they cannot, null if they can.
     */
    public function checkPropertyLimit(?string $tenantId = null): ?JsonResponse
    {
        $user = auth()->user();

        if (!SubscriptionHelper::hasActiveSubscription($user, 'seller', $tenantId)) {
            return response()->json([
                'message' => 'Your free plan has expired. Please upgrade to a paid plan to continue.',
            ], 403);
        }

        if (!SubscriptionHelper::canCreateProperty($user, $tenantId)) {
            $remaining = SubscriptionHelper::getPropertyLimit($user, 'seller', $tenantId);

            return response()->json([
                'message' => "You have reached the property limit for your current plan.",
                'remaining' => $remaining,
            ], 403);
        }

        return null;
    }

    /**
     * Ensure the user can create a property, or abort/redirect.
     */
    public function validatePropertyLimit(?string $tenantId = null)
    {
        $user = auth()->user();
        $tenantId = $tenantId ?? (tenant('id') ?? null);

        if (!SubscriptionHelper::hasActiveSubscription($user, 'seller', $tenantId)) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Your subscription has expired.'], 403);
            }
            return redirect()->back()->with('error', 'Your subscription has expired. Please upgrade to continue.');
        }

        if (!SubscriptionHelper::canCreateProperty($user, $tenantId)) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Property limit reached.'], 403);
            }
            return redirect()->back()->with('error', 'You have reached the property limit for your current plan. Please upgrade to add more listings.');
        }

        return null;
    }

    /**
     * Check if the current user can create a service.
     * Returns an error response if they cannot, null if they can.
     */
    public function checkServiceLimit(?string $tenantId = null): ?JsonResponse
    {
        $user = auth()->user();

        if (!SubscriptionHelper::hasActiveSubscription($user, 'vendor', $tenantId)) {
            return response()->json([
                'message' => 'Your free plan has expired. Please upgrade to a paid plan to continue.',
            ], 403);
        }

        if (!SubscriptionHelper::canCreateService($user, $tenantId)) {
            $remaining = SubscriptionHelper::getServiceLimit($user, 'vendor', $tenantId);

            return response()->json([
                'message' => "You have reached the service limit for your current plan.",
                'remaining' => $remaining,
            ], 403);
        }

        return null;
    }

    /**
     * Ensure the user can create a service, or abort/redirect.
     */
    public function validateServiceLimit(?string $tenantId = null)
    {
        $user = auth()->user();
        $tenantId = $tenantId ?? (tenant('id') ?? null);

        if (!SubscriptionHelper::hasActiveSubscription($user, 'vendor', $tenantId)) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Your subscription has expired.'], 403);
            }
            return redirect()->back()->with('error', 'Your subscription has expired. Please upgrade to continue.');
        }

        if (!SubscriptionHelper::canCreateService($user, $tenantId)) {
            if (request()->expectsJson()) {
                return response()->json(['message' => 'Service limit reached.'], 403);
            }
            return redirect()->back()->with('error', 'You have reached the service limit for your current plan. Please upgrade to add more services.');
        }

        return null;
    }

    /**
     * Get subscription status info that can be included in API responses.
     */
    public function getSubscriptionInfo(string $role, ?string $tenantId = null): array
    {
        $user = auth()->user();
        $subscription = SubscriptionHelper::getActiveSubscription($user, $role, $tenantId);

        if (!$subscription) {
            return [
                'active' => false,
                'message' => 'No active subscription',
            ];
        }

        $package = $subscription->package;
        $daysRemaining = SubscriptionHelper::getDaysUntilExpiry($user, $role, $tenantId);

        return [
            'active' => true,
            'package_name' => $package->name,
            'is_free' => $package->is_free,
            'max_properties' => $package->max_properties,
            'max_services' => $package->max_services,
            'expires_at' => $subscription->ends_at->toIso8601String(),
            'days_remaining' => $daysRemaining,
            'status_message' => SubscriptionHelper::getSubscriptionStatusMessage($user, $role, $tenantId),
        ];
    }

    /**
     * Abort with 403 if subscription has expired for a given role.
     */
    public function requireActiveSubscription(string $role, ?string $tenantId = null): void
    {
        $user = auth()->user();

        if (!SubscriptionHelper::hasActiveSubscription($user, $role, $tenantId)) {
            abort(403, 'Your subscription has expired. Please upgrade to a paid plan.');
        }
    }
}
