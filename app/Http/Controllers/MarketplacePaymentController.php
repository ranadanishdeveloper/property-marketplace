<?php

namespace App\Http\Controllers;

use App\Models\MarketplacePackage;
use App\Models\MarketplaceSubscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StripeService;
use App\Services\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Stripe\StripeClient;

class MarketplacePaymentController extends Controller
{
    protected StripeClient $stripe;
    protected StripeService $stripeService;
    protected SubscriptionService $subscriptionService;

    public function __construct(StripeService $stripeService, SubscriptionService $subscriptionService)
    {
        $this->stripe = new StripeClient(config('stripe.secret_key'));
        $this->stripeService = $stripeService;
        $this->subscriptionService = $subscriptionService;
    }

    public function getPackagesByRole(Request $request, string $role)
    {
        abort_unless(in_array($role, ['seller', 'vendor', 'buyer']), 404);

        $tenantId = $request->query('tenant_id');
        
        $query = MarketplacePackage::on('central')
            ->active()
            ->forRole($role)
            ->orderBy('price');
            
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $packages = $query->get();

        return response()->json([
            'success' => true,
            'packages' => $packages,
        ]);
    }

    public function purchasePackage(Request $request)
    {
        $request->validate([
            'package_id' => 'required|numeric',
            'tenant_id' => 'required|string',
            'role' => 'required|string|in:seller,vendor,buyer',
        ]);

        try {
            /** @var User $user */
            $user = auth()->user();
            $tenant = Tenant::on('central')->findOrFail($request->tenant_id);
            $package = MarketplacePackage::on('central')
                ->active()
                ->where('role', $request->role)
                ->where('tenant_id', $tenant->id)
                ->findOrFail($request->package_id);

            $currentSubscription = $this->subscriptionService->getActiveSubscription($user, $request->role, $tenant->id);

            if ($currentSubscription && (int) $currentSubscription->package_id === (int) $package->id) {
                return response()->json([
                    'success' => true,
                    'message' => 'This package is already active.',
                    'action' => 'already_active',
                ]);
            }

            if ($package->is_free || (float) $package->price === 0.0) {
                $subscription = $this->activateFreePackage($user, $tenant->id, $request->role, $package, $currentSubscription);

                return response()->json([
                    'success' => true,
                    'message' => 'Free plan activated successfully.',
                    'action' => 'activated',
                    'subscription' => [
                        'id' => $subscription->id,
                        'status' => $subscription->status,
                        'expires_at' => optional($subscription->ends_at)->toIso8601String(),
                    ],
                ]);
            }

            $stripeCustomer = $this->stripeService->getOrCreateCustomer($user);

            if (! $package->stripe_price_id) {
                $this->stripeService->createPrice($package, 'month');
                $package->refresh();
            }

            $stripeSubscription = $this->stripe->subscriptions->create([
                'customer' => $stripeCustomer->id,
                'items' => [['price' => $package->stripe_price_id]],
                'metadata' => [
                    'user_id' => $user->id,
                    'tenant_id' => $tenant->id,
                    'package_id' => $package->id,
                    'package_type' => 'marketplace',
                    'role' => $request->role,
                ],
                'payment_behavior' => config('stripe.payment_behavior', 'default_incomplete'),
                'payment_settings' => [
                    'save_default_payment_method' => 'on_subscription',
                ],
            ]);

            $subscription = MarketplaceSubscription::on('central')->create([
                'user_id' => $user->id,
                'tenant_id' => $tenant->id,
                'package_id' => $package->id,
                'stripe_customer_id' => $stripeCustomer->id,
                'role' => $request->role,
                'stripe_subscription_id' => $stripeSubscription->id,
                'status' => 'pending',
                'auto_renew' => true,
                'payment_method' => 'stripe',
                'currency' => strtoupper(config('stripe.currency', 'usd')),
            ]);

            return response()->json([
                'success' => true,
                'subscription_id' => $subscription->id,
                'stripe_subscription_id' => $stripeSubscription->id,
                'client_secret' => $this->resolveClientSecret($stripeSubscription),
                'action' => 'payment_required',
            ]);
        } catch (\Exception $e) {
            \Log::error('Marketplace purchase failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to start marketplace subscription: '.$e->getMessage(),
            ], 500);
        }
    }

    public function confirmSubscription(Request $request)
    {
        $request->validate([
            'subscription_id' => 'required|numeric',
            'payment_intent_id' => 'required|string',
        ]);

        try {
            /** @var User $user */
            $user = auth()->user();

            $localSubscription = MarketplaceSubscription::on('central')
                ->with('package')
                ->where('id', $request->subscription_id)
                ->where('user_id', $user->id)
                ->firstOrFail();

            $paymentIntent = $this->stripe->paymentIntents->retrieve($request->payment_intent_id);
            if ($paymentIntent->status !== 'succeeded') {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment is not complete yet. Current status: '.$paymentIntent->status,
                ], 400);
            }

            $stripeSubscription = $this->stripe->subscriptions->retrieve($localSubscription->stripe_subscription_id);
            if (! in_array($stripeSubscription->status, ['active', 'trialing'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stripe subscription is not active. Current status: '.$stripeSubscription->status,
                ], 400);
            }

            $currentSubscription = MarketplaceSubscription::on('central')
                ->active()
                ->where('user_id', $user->id)
                ->where('tenant_id', $localSubscription->tenant_id)
                ->where('role', $localSubscription->role)
                ->where('id', '!=', $localSubscription->id)
                ->latest()
                ->first();

            if ($currentSubscription) {
                $this->cancelCurrentSubscription($currentSubscription, true);
            }

            $localSubscription->update([
                'package_id' => $localSubscription->package_id,
                'stripe_customer_id' => $stripeSubscription->customer,
                'status' => 'active',
                'auto_renew' => ! $stripeSubscription->cancel_at_period_end,
                'starts_at' => Carbon::createFromTimestamp($stripeSubscription->current_period_start ?? now()->timestamp),
                'ends_at' => Carbon::createFromTimestamp($stripeSubscription->current_period_end),
                'grace_period_ends_at' => null,
                'payment_method' => 'stripe',
                'currency' => strtoupper(config('stripe.currency', 'usd')),
            ]);

            $localSubscription->refresh()->load('package');

            return response()->json([
                'success' => true,
                'message' => 'Marketplace subscription activated successfully.',
                'subscription' => [
                    'id' => $localSubscription->id,
                    'role' => $localSubscription->role,
                    'status' => $localSubscription->status,
                    'auto_renew' => $localSubscription->auto_renew,
                    'started_at' => optional($localSubscription->starts_at)->toIso8601String(),
                    'expires_at' => optional($localSubscription->ends_at)->toIso8601String(),
                    'package' => [
                        'id' => $localSubscription->package->id,
                        'name' => $localSubscription->package->name,
                        'price' => $localSubscription->package->price,
                        'max_properties' => $localSubscription->package->max_properties,
                        'max_services' => $localSubscription->package->max_services,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Marketplace subscription confirmation failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm marketplace subscription: '.$e->getMessage(),
            ], 500);
        }
    }

    public function getActiveSubscription(Request $request)
    {
        $request->validate([
            'role' => 'required|in:seller,vendor,buyer',
            'tenant_id' => 'required|string',
        ]);

        try {
            /** @var User $user */
            $user = auth()->user();
            $subscription = $this->subscriptionService->getActiveSubscription($user, $request->role, $request->tenant_id);

            if (! $subscription) {
                return response()->json([
                    'success' => true,
                    'subscription' => null,
                    'message' => 'No active marketplace subscription found.',
                ]);
            }

            $subscription->load('package');
            $daysRemaining = $subscription->ends_at ? now()->diffInDays($subscription->ends_at, false) : null;

            return response()->json([
                'success' => true,
                'subscription' => [
                    'id' => $subscription->id,
                    'role' => $subscription->role,
                    'status' => $subscription->status,
                    'auto_renew' => $subscription->auto_renew,
                    'started_at' => optional($subscription->starts_at)->toIso8601String(),
                    'expires_at' => optional($subscription->ends_at)->toIso8601String(),
                    'grace_period_ends_at' => optional($subscription->grace_period_ends_at)->toIso8601String(),
                    'days_remaining' => $daysRemaining,
                    'is_expiring_soon' => $daysRemaining !== null && $daysRemaining <= 7,
                    'is_on_grace_period' => $subscription->isOnGracePeriod(),
                    'package' => [
                        'id' => $subscription->package->id,
                        'name' => $subscription->package->name,
                        'price' => $subscription->package->price,
                        'interval' => $subscription->package->interval,
                        'is_free' => $subscription->package->is_free,
                        'max_properties' => $subscription->package->max_properties,
                        'max_services' => $subscription->package->max_services,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Marketplace subscription lookup failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve marketplace subscription.',
            ], 500);
        }
    }

    public function cancelSubscription(Request $request)
    {
        $request->validate([
            'role' => 'required|in:seller,vendor,buyer',
            'tenant_id' => 'required|string',
        ]);

        try {
            /** @var User $user */
            $user = auth()->user();
            $subscription = $this->subscriptionService->getActiveSubscription($user, $request->role, $request->tenant_id);

            if (! $subscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active marketplace subscription found.',
                ], 404);
            }

            if (! $subscription->stripe_subscription_id || $subscription->package?->is_free) {
                $subscription->update([
                    'status' => 'cancelled',
                    'auto_renew' => false,
                    'cancelled_at' => now(),
                    'ends_at' => now(),
                    'grace_period_ends_at' => null,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Marketplace subscription cancelled successfully.',
                ]);
            }

            $stripeSubscription = $this->stripe->subscriptions->update($subscription->stripe_subscription_id, [
                'cancel_at_period_end' => true,
            ]);

            $subscription->update([
                'auto_renew' => false,
                'cancelled_at' => now(),
                'ends_at' => Carbon::createFromTimestamp($stripeSubscription->current_period_end),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Auto-renewal disabled. The subscription will stay active until the current monthly period ends.',
                'subscription' => [
                    'id' => $subscription->id,
                    'expires_at' => optional($subscription->fresh()->ends_at)->toIso8601String(),
                    'auto_renew' => false,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Marketplace cancellation failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel marketplace subscription: '.$e->getMessage(),
            ], 500);
        }
    }

    protected function activateFreePackage(
        User $user,
        string $tenantId,
        string $role,
        MarketplacePackage $package,
        ?MarketplaceSubscription $currentSubscription = null
    ): MarketplaceSubscription {
        if ($currentSubscription) {
            $this->cancelCurrentSubscription($currentSubscription, true);
        }

        MarketplaceSubscription::on('central')
            ->where('user_id', $user->id)
            ->where('tenant_id', $tenantId)
            ->where('role', $role)
            ->where('status', 'pending')
            ->update([
                'status' => 'cancelled',
                'auto_renew' => false,
                'cancelled_at' => now(),
            ]);

        return MarketplaceSubscription::on('central')->create([
            'user_id' => $user->id,
            'tenant_id' => $tenantId,
            'package_id' => $package->id,
            'role' => $role,
            'status' => 'active',
            'auto_renew' => false,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
            'payment_method' => 'free',
            'currency' => strtoupper(config('stripe.currency', 'usd')),
        ]);
    }

    protected function cancelCurrentSubscription(MarketplaceSubscription $subscription, bool $immediately = true): void
    {
        if ($subscription->stripe_subscription_id) {
            try {
                if ($immediately) {
                    $this->stripeService->cancelSubscription($subscription->stripe_subscription_id);
                } else {
                    $this->stripe->subscriptions->update($subscription->stripe_subscription_id, [
                        'cancel_at_period_end' => true,
                    ]);
                }
            } catch (\Exception $e) {
                \Log::warning('Failed to cancel existing marketplace Stripe subscription', [
                    'subscription_id' => $subscription->id,
                    'stripe_subscription_id' => $subscription->stripe_subscription_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $update = [
            'auto_renew' => false,
            'cancelled_at' => now(),
            'grace_period_ends_at' => null,
        ];

        if ($immediately) {
            $update['status'] = 'cancelled';
            $update['ends_at'] = now();
        }

        $subscription->update($update);
    }

    protected function resolveClientSecret($subscription): ?string
    {
        if (! $subscription->latest_invoice) {
            return null;
        }

        $invoice = is_string($subscription->latest_invoice)
            ? $this->stripe->invoices->retrieve($subscription->latest_invoice)
            : $subscription->latest_invoice;

        if (! isset($invoice->payment_intent)) {
            return null;
        }

        $paymentIntent = is_string($invoice->payment_intent)
            ? $this->stripe->paymentIntents->retrieve($invoice->payment_intent)
            : $invoice->payment_intent;

        return $paymentIntent->client_secret ?? null;
    }
}
