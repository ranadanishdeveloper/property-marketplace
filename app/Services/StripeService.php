<?php

namespace App\Services;

use App\Models\OrganizationPackage;
use App\Models\OrganizationSubscription;
use App\Models\Tenant;
use App\Models\User;
use App\Models\MarketplacePackage;
use App\Models\MarketplaceSubscription;
use Stripe\StripeClient;
use Illuminate\Support\Facades\Schema;

class StripeService
{
    protected $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('stripe.secret_key'));
    }

    /**
     * Create or retrieve a Stripe product for a package (generic or organization)
     */
    public function createOrGetProduct($package)
    {
        // Check if product already exists
        if (isset($package->stripe_product_id) && $package->stripe_product_id) {
            try {
                return $this->stripe->products->retrieve($package->stripe_product_id);
            } catch (\Exception $e) {
                \Log::warning('Failed to retrieve Stripe product: ' . $e->getMessage());
            }
        }

        // Create new product
        $product = $this->stripe->products->create([
            'name' => $package->name,
            'description' => is_string($package->features) ? $package->features : json_encode($package->features),
            'metadata' => [
                'package_id' => $package->id,
                'package_type' => get_class($package) === MarketplacePackage::class ? 'marketplace' : 'organization',
            ],
        ]);

        // Save product ID to database if the column exists
        if (Schema::connection('central')->hasColumn($package->getTable(), 'stripe_product_id')) {
            $package->update(['stripe_product_id' => $product->id]);
        }

        return $product;
    }

    /**
     * Create a price for a package
     */
    public function createPrice($package, string $interval = 'month')
    {
        $product = $this->createOrGetProduct($package);

        $price = $this->stripe->prices->create([
            'unit_amount' => (int) ($package->price * 100),
            'currency' => config('stripe.currency', 'usd'),
            'recurring' => ['interval' => 'month'],
            'product' => $product->id,
            'metadata' => [
                'package_id' => $package->id,
                'role' => $package->role ?? 'organization',
            ],
        ]);

        // Save price ID to database if the column exists
        if (Schema::connection('central')->hasColumn($package->getTable(), 'stripe_price_id')) {
            $package->update(['stripe_price_id' => $price->id]);
        }

        return $price;
    }

    /**
     * Create a Stripe customer
     */
    public function createCustomer(User $user, $subscriptionData = [])
    {
        $customer = $this->stripe->customers->create([
            'email' => $user->email,
            'name' => $user->name,
            'metadata' => [
                'user_id' => $user->id,
                ...$subscriptionData,
            ],
        ]);

        return $customer;
    }

    /**
     * Get or create customer
     */
    public function getOrCreateCustomer(User $user)
    {
        // Look up any existing stripe_customer_id across the user's subscriptions
        $existing = OrganizationSubscription::on('central')
            ->where('user_id', $user->id)
            ->whereNotNull('stripe_customer_id')
            ->latest()
            ->first();

        if (! $existing) {
            $existing = MarketplaceSubscription::on('central')
                ->where('user_id', $user->id)
                ->whereNotNull('stripe_customer_id')
                ->latest()
                ->first();
        }

        if ($existing) {
            try {
                return $this->stripe->customers->retrieve($existing->stripe_customer_id);
            } catch (\Exception $e) {
                \Log::warning('Failed to retrieve Stripe customer: '.$e->getMessage());
            }
        }

        return $this->createCustomer($user);
    }

    /**
     * Create subscription
     */
    public function createSubscription(User $user, OrganizationPackage $package, $tenantName, $priceId = null)
    {
        $customer = $this->getOrCreateCustomer($user);

        // Get or create price
        if (! $priceId) {
            $price   = $this->createPrice($package);
            $priceId = $price->id;
        }

        // Create subscription
        $subscription = $this->stripe->subscriptions->create([
            'customer' => $customer->id,
            'items'    => [['price' => $priceId]],
            'metadata' => [
                'user_id'     => $user->id,
                'package_id'  => $package->id,
                'tenant_name' => $tenantName,
            ],
            'payment_behavior' => 'default_incomplete',
            'payment_settings' => [
                'save_default_payment_method' => 'on_subscription',
            ],
        ]);

        return $subscription;
    }

    /**
     * Update subscription
     */
    public function updateSubscription($subscriptionId, $data)
    {
        return $this->stripe->subscriptions->update($subscriptionId, $data);
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription($subscriptionId, $atPeriodEnd = false)
    {
        return $this->stripe->subscriptions->cancel(
            $subscriptionId,
            ['invoice_now' => !$atPeriodEnd]
        );
    }

    /**
     * Process successful payment
     */
    public function processSuccessfulPayment(User $user, OrganizationPackage $package, $subscriptionId, $tenantName, $domain = null)
    {
        $subscription = $this->stripe->subscriptions->retrieve($subscriptionId);

        // Create tenant (without stripe/package columns — those live in organization_subscriptions)
        $slug   = \Illuminate\Support\Str::slug($tenantName);
        $tenant = Tenant::create([
            'id'       => Tenant::where('id', $slug)->exists() ? $slug.'-'.\Illuminate\Support\Str::random(4) : $slug,
            'name'     => $tenantName,
            'owner_id' => $user->id,
            'status'   => 'active',
        ]);

        // Create domain
        if ($domain) {
            $tenant->domains()->create(['domain' => $domain.'.'.config('tenancy.domain')]);
        } else {
            $autoSubdomain = \Illuminate\Support\Str::slug($tenantName).'-'.\Illuminate\Support\Str::random(5);
            $tenant->domains()->create(['domain' => $autoSubdomain.'.'.config('tenancy.domain')]);
        }

        // Write the central subscription record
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
                'subscription_ends_at'   => \Carbon\Carbon::createFromTimestamp($subscription->current_period_end),
                'payment_method'         => 'stripe',
                'currency'               => 'AED',
            ]
        );

        return $tenant;
    }

    /**
     * Get invoice
     */
    public function getInvoice($invoiceId)
    {
        return $this->stripe->invoices->retrieve($invoiceId);
    }

    /**
     * List invoices for customer
     */
    public function getCustomerInvoices($customerId, $limit = 10)
    {
        return $this->stripe->invoices->all([
            'customer' => $customerId,
            'limit' => $limit,
        ]);
    }

    /**
     * Get subscription details
     */
    public function getSubscription($subscriptionId)
    {
        return $this->stripe->subscriptions->retrieve($subscriptionId);
    }

    /**
     * Refund charge
     */
    public function refundCharge($chargeId, $amount = null)
    {
        $data = [];
        if ($amount) {
            $data['amount'] = (int)($amount * 100);
        }

        return $this->stripe->refunds->create([
            'charge' => $chargeId,
            ...$data,
        ]);
    }

    /**
     * Handle subscription event
     */
    public function handleSubscriptionEvent($subscriptionId, $status)
    {
        $orgSub = OrganizationSubscription::findByStripeSubscription($subscriptionId);

        if (! $orgSub) {
            return false;
        }

        $mappedStatus = match ($status) {
            'active'   => 'active',
            'trialing' => 'active',
            'past_due' => 'past_due',
            'unpaid'   => 'expired',
            'canceled' => 'expired',
            default    => $orgSub->status,
        };

        $orgSub->update(['status' => $mappedStatus]);

        if ($orgSub->tenant_id) {
            $tenantStatus = in_array($mappedStatus, ['active', 'past_due']) ? 'active' : 'expired';
            Tenant::where('id', $orgSub->tenant_id)->update(['status' => $tenantStatus]);
        }

        return true;
    }
}
