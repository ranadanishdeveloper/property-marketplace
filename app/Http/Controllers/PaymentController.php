<?php

namespace App\Http\Controllers;

use App\Models\OrganizationBillingHistory;
use App\Models\OrganizationPackage;
use App\Models\OrganizationSubscription;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Stripe\StripeClient;

class PaymentController extends Controller
{
    protected $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('stripe.secret_key'));
    }

    /**
     * Get prices for a package (retrieve from Stripe or create them).
     */
    public function getPackagePrices(Request $request)
    {
        try {
            $package = OrganizationPackage::on('central')->find($request->route('package'));

            if (! $package) {
                return response()->json(['success' => false, 'message' => 'Package not found'], 404);
            }

            $prices = $this->stripe->prices->all([
                'product' => $package->stripe_product_id ?? '',
                'limit'   => 10,
            ]);

            return response()->json(['success' => true, 'prices' => $prices->data, 'package' => $package]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to retrieve prices: '.$e->getMessage()], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // CREATE PAYMENT INTENT  (new-org purchase flow)
    // POST /api/payments/create-intent
    // ─────────────────────────────────────────────────────────────────────
    public function createPaymentIntent(Request $request)
    {
        $request->validate([
            'package_id'  => 'required|numeric',
            'tenant_name' => 'required|string|max:100',
        ]);

        try {
            /** @var User $user */
            $user    = auth()->user();
            $package = OrganizationPackage::on('central')->findOrFail($request->package_id);

            // Create or retrieve Stripe customer
            $stripeCustomer = $this->getOrCreateStripeCustomer($user);

            // Lazily create Stripe Product & Price on the package record
            $this->ensureStripeProduct($package);
            $this->ensureStripePrice($package);

            // Create an incomplete Stripe subscription
            $subscription = $this->stripe->subscriptions->create([
                'customer' => $stripeCustomer->id,
                'items'    => [['price' => $package->stripe_price_id]],
                'metadata' => [
                    'user_id'     => $user->id,
                    'package_id'  => $package->id,
                    'tenant_name' => $request->tenant_name,
                ],
                'payment_behavior' => 'default_incomplete',
                'payment_settings' => ['save_default_payment_method' => 'on_subscription'],
            ]);

            // Persist a PENDING OrganizationSubscription (tenant_id still null until
            // the tenant is created in confirmPayment)
            OrganizationSubscription::on('central')->updateOrCreate(
                ['stripe_subscription_id' => $subscription->id],
                [
                    'user_id'                => $user->id,
                    'package_id'             => $package->id,
                    'stripe_customer_id'     => $stripeCustomer->id,
                    'stripe_subscription_id' => $subscription->id,
                    'status'                 => 'pending',
                    'payment_method'         => 'stripe',
                    'currency'               => 'AED',
                ]
            );

            // Resolve client_secret from the subscription's latest invoice
            $clientSecret = $this->resolveClientSecret($subscription);

            return response()->json([
                'success'         => true,
                'subscription_id' => $subscription->id,
                'client_secret'   => $clientSecret,
                'public_key'      => config('stripe.public_key'),
            ]);
        } catch (\Exception $e) {
            \Log::error('Payment Intent Creation Error:', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Failed to create payment intent: '.$e->getMessage()], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // CONFIRM PAYMENT  (new-org purchase – called after card confirmed)
    // POST /api/payments/confirm
    // ─────────────────────────────────────────────────────────────────────
    public function confirmPayment(Request $request)
    {
        $request->validate([
            'subscription_id' => 'required|string',
            'package_id'      => 'required|numeric',
            'tenant_name'     => 'required|string|max:100',
        ]);

        try {
            /** @var User $user */
            $user         = auth()->user();
            $package      = OrganizationPackage::on('central')->findOrFail($request->package_id);
            $subscription = $this->stripe->subscriptions->retrieve($request->subscription_id);

            if ($subscription->status !== 'active' && $subscription->status !== 'trialing') {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription is not active. Status: '.$subscription->status,
                ], 400);
            }

            // Create the Tenant record
            $slug   = Str::slug($request->tenant_name);
            $tenant = Tenant::create([
                'id'       => Tenant::where('id', $slug)->exists() ? $slug.'-'.Str::random(4) : $slug,
                'name'     => $request->tenant_name,
                'owner_id' => $user->id,
                'status'   => 'active',
            ]);

            // Assign a domain
            $tenant->domains()->create(['domain' => $tenant->id.'.localhost']);

            // Mirror the owner inside the tenant database
            $hashedPassword = $user->getAttributes()['password'];
            $tenant->run(function () use ($user, $hashedPassword) {
                $tenantUser = \App\Models\User::updateOrCreate(
                    ['email' => $user->email],
                    ['name' => $user->name, 'password' => $hashedPassword, 'is_super_admin' => false]
                );
                $ownerRole = \App\Models\Role::where('slug', 'owner')->first();
                if ($ownerRole && ! $tenantUser->roles()->where('roles.id', $ownerRole->id)->exists()) {
                    $tenantUser->roles()->attach($ownerRole->id);
                }
            });

            // Now that the tenant exists, finalize the OrganizationSubscription row
            OrganizationSubscription::on('central')->updateOrCreate(
                ['stripe_subscription_id' => $subscription->id],
                [
                    'tenant_id'              => $tenant->id,
                    'user_id'                => $user->id,
                    'package_id'             => $package->id,
                    'stripe_customer_id'     => $subscription->customer,
                    'stripe_subscription_id' => $subscription->id,
                    'status'                 => 'active',
                    'subscription_starts_at' => now(),
                    'subscription_ends_at'   => Carbon::createFromTimestamp($subscription->current_period_end),
                    'payment_method'         => 'stripe',
                    'currency'               => 'AED',
                ]
            );

            return response()->json([
                'success'      => true,
                'message'      => 'Payment successful. Your organization has been created.',
                'tenant'       => $tenant,
                'subscription' => [
                    'id'                 => $subscription->id,
                    'status'             => $subscription->status,
                    'current_period_end' => $subscription->current_period_end,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Payment Confirmation Error:', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Failed to confirm payment: '.$e->getMessage()], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // CONFIRM UPGRADE PAYMENT  (existing org upgrades its plan)
    // POST /api/payments/confirm-upgrade/{tenant}
    // ─────────────────────────────────────────────────────────────────────
    public function confirmUpgradePayment(Request $request)
    {
        $request->validate([
            'subscription_id' => 'required|string',
            'package_id'      => 'required|numeric',
        ]);

        try {
            /** @var User $user */
            $user     = auth()->user();
            $package  = OrganizationPackage::on('central')->findOrFail($request->package_id);
            $tenantId = $request->route('tenant');

            if (! $tenantId) {
                return response()->json(['success' => false, 'message' => 'Tenant not found in context.'], 400);
            }

            $subscription = $this->stripe->subscriptions->retrieve($request->subscription_id);

            if ($subscription->status !== 'active' && $subscription->status !== 'trialing') {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription is not active. Status: '.$subscription->status,
                ], 400);
            }

            $tenant = Tenant::on('central')->find($tenantId);
            if (! $tenant) {
                return response()->json(['success' => false, 'message' => 'Organization not found.'], 404);
            }

            $billingStart = now();
            $billingEnd   = Carbon::createFromTimestamp($subscription->current_period_end);

            // Upsert the OrganizationSubscription — use stripe_subscription_id as the
            // canonical key so we update the pending row created by createPaymentIntent
            // rather than inserting a duplicate (which would violate the unique constraint).
            OrganizationSubscription::on('central')->updateOrCreate(
                ['stripe_subscription_id' => $subscription->id],
                [
                    'tenant_id'              => $tenant->id,
                    'user_id'                => $user->id,
                    'package_id'             => $package->id,
                    'stripe_customer_id'     => $subscription->customer,
                    'status'                 => 'active',
                    'subscription_starts_at' => $billingStart,
                    'subscription_ends_at'   => $billingEnd,
                    'payment_method'         => 'stripe',
                    'currency'               => 'AED',
                ]
            );

            // Write invoice / audit row
            OrganizationBillingHistory::on('central')->create([
                'organization_id'         => $tenant->id,
                'user_id'                 => $user->id,
                'package_id'              => $package->id,
                'stripe_payment_intent_id' => $request->subscription_id,
                'transaction_id'          => $subscription->id,
                'amount'                  => $package->price,
                'currency'                => 'AED',
                'status'                  => 'success',
                'billing_start_date'      => $billingStart,
                'billing_end_date'        => $billingEnd,
                'payment_method'          => 'stripe',
                'invoice_number'          => OrganizationBillingHistory::generateInvoiceNumber(),
                'description'             => 'Subscription upgrade to '.$package->name,
            ]);

            return response()->json([
                'success'      => true,
                'message'      => 'Payment successful. Your plan has been upgraded to '.$package->name,
                'tenant'       => $tenant,
                'package'      => ['name' => $package->name, 'price' => $package->price],
                'subscription' => [
                    'id'                 => $subscription->id,
                    'status'             => $subscription->status,
                    'current_period_end' => $subscription->current_period_end,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Upgrade Payment Confirmation Error:', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Failed to confirm upgrade payment: '.$e->getMessage()], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // GET SUBSCRIPTION DETAILS
    // GET /api/payments/subscription
    // ─────────────────────────────────────────────────────────────────────
    public function getSubscription(Request $request)
    {
        try {
            /** @var User $user */
            $user = auth()->user();

            $orgSub = OrganizationSubscription::on('central')
                ->where('user_id', $user->id)
                ->whereNotNull('stripe_subscription_id')
                ->latest()
                ->first();

            if (! $orgSub || ! $orgSub->stripe_subscription_id) {
                return response()->json(['success' => false, 'message' => 'No subscription found for this user.'], 404);
            }

            $subscription = $this->stripe->subscriptions->retrieve($orgSub->stripe_subscription_id);

            return response()->json([
                'success'      => true,
                'subscription' => [
                    'id'                   => $subscription->id,
                    'status'               => $subscription->status,
                    'current_period_start' => $subscription->current_period_start,
                    'current_period_end'   => $subscription->current_period_end,
                    'cancel_at_period_end' => $subscription->cancel_at_period_end,
                    'amount'               => $subscription->items->data[0]->price->unit_amount / 100,
                    'currency'             => $subscription->items->data[0]->price->currency,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to retrieve subscription: '.$e->getMessage()], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // CANCEL SUBSCRIPTION
    // POST /api/payments/cancel-subscription
    // ─────────────────────────────────────────────────────────────────────
    public function cancelSubscription(Request $request)
    {
        try {
            /** @var User $user */
            $user = auth()->user();

            $orgSub = OrganizationSubscription::on('central')
                ->where('user_id', $user->id)
                ->whereNotNull('stripe_subscription_id')
                ->active()
                ->latest()
                ->first();

            if (! $orgSub) {
                return response()->json(['success' => false, 'message' => 'No active subscription found for this user.'], 404);
            }

            $subscription = $this->stripe->subscriptions->cancel($orgSub->stripe_subscription_id);

            // Mark the subscription row as cancelled
            $orgSub->update([
                'status'       => 'cancelled',
                'cancelled_at' => now(),
            ]);

            // Mark the tenant as expired (if linked)
            if ($orgSub->tenant_id) {
                Tenant::where('id', $orgSub->tenant_id)->update(['status' => 'expired']);
            }

            return response()->json([
                'success'      => true,
                'message'      => 'Subscription cancelled successfully.',
                'subscription' => [
                    'id'          => $subscription->id,
                    'status'      => $subscription->status,
                    'canceled_at' => $subscription->canceled_at,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to cancel subscription: '.$e->getMessage()], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Return an existing Stripe customer or create a new one.
     * The customer ID now lives in organization_subscriptions.
     */
    protected function getOrCreateStripeCustomer(User $user)
    {
        $existing = OrganizationSubscription::on('central')
            ->where('user_id', $user->id)
            ->whereNotNull('stripe_customer_id')
            ->latest()
            ->first();

        if ($existing) {
            try {
                return $this->stripe->customers->retrieve($existing->stripe_customer_id);
            } catch (\Exception $e) {
                \Log::warning('Failed to retrieve Stripe customer, creating new: '.$e->getMessage());
            }
        }

        return $this->stripe->customers->create([
            'email'    => $user->email,
            'name'     => $user->name,
            'metadata' => ['user_id' => $user->id],
        ]);
    }

    /**
     * Lazily create a Stripe Product for the package if it doesn't exist yet.
     */
    protected function ensureStripeProduct(OrganizationPackage $package): void
    {
        if (! $package->stripe_product_id) {
            $product = $this->stripe->products->create([
                'name'        => $package->name,
                'description' => $package->features,
                'metadata'    => ['package_id' => $package->id],
            ]);
            $package->update(['stripe_product_id' => $product->id]);
        }
    }

    /**
     * Lazily create a Stripe Price (recurring monthly) for the package.
     */
    protected function ensureStripePrice(OrganizationPackage $package): void
    {
        if (! $package->stripe_price_id) {
            $price = $this->stripe->prices->create([
                'currency'    => config('stripe.currency', 'usd'),
                'unit_amount' => (int) ($package->price * 100),
                'recurring'   => ['interval' => 'month', 'interval_count' => 1],
                'product'     => $package->stripe_product_id,
                'metadata'    => ['package_id' => $package->id],
            ]);
            $package->update(['stripe_price_id' => $price->id]);
        }
    }

    /**
     * Extract the client_secret from a newly created Stripe subscription.
     */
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

        $pi = is_string($invoice->payment_intent)
            ? $this->stripe->paymentIntents->retrieve($invoice->payment_intent)
            : $invoice->payment_intent;

        return $pi->client_secret ?? null;
    }
}
