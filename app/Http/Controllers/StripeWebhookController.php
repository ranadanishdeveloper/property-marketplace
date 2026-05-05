<?php

namespace App\Http\Controllers;

use App\Models\OrganizationSubscription;
use App\Models\MarketplaceSubscription;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Stripe\Webhook;
use Stripe\StripeClient;

class StripeWebhookController extends Controller
{
    protected StripeClient $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('stripe.secret_key'));
    }

    /**
     * Handle incoming Stripe webhook events.
     */
    public function handleWebhook(Request $request)
    {
        $payload   = @file_get_contents('php://input');
        $sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        $secret    = config('stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (\UnexpectedValueException $e) {
            \Log::error('Invalid Stripe payload: '.$e->getMessage());

            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            \Log::error('Stripe signature verification failed: '.$e->getMessage());

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        switch ($event->type) {
            case 'customer.subscription.updated':
                $this->handleSubscriptionUpdated($event->data->object);
                break;

            case 'customer.subscription.deleted':
                $this->handleSubscriptionDeleted($event->data->object);
                break;

            case 'invoice.payment_succeeded':
                $this->handleInvoicePaymentSucceeded($event->data->object);
                break;

            case 'invoice.payment_failed':
                $this->handleInvoicePaymentFailed($event->data->object);
                break;

            case 'charge.refunded':
                $this->handleChargeRefunded($event->data->object);
                break;
        }

        return response()->json(['status' => 'success']);
    }

    // ─────────────────────────────────────────────────────────────────────
    // EVENT HANDLERS  – all use OrganizationSubscription as single source of truth
    // ─────────────────────────────────────────────────────────────────────

    protected function handleSubscriptionUpdated($subscription): void
    {
        try {
            $packageType = $subscription->metadata->package_type ?? 'organization';
            
            if ($packageType === 'marketplace') {
                $sub = MarketplaceSubscription::findByStripeSubscription($subscription->id);
            } else {
                $sub = OrganizationSubscription::findByStripeSubscription($subscription->id);
            }

            if (! $sub) {
                \Log::warning('Subscription not found for Stripe sub: '.$subscription->id);
                return;
            }

            $status = match ($subscription->status) {
                'active'   => 'active',
                'trialing' => 'active',
                'past_due' => 'past_due',
                'unpaid', 'canceled' => 'expired',
                default => $sub->status,
            };

            $updateData = ['status' => $status];
            
            if ($packageType === 'marketplace') {
                $updateData['ends_at'] = Carbon::createFromTimestamp($subscription->current_period_end);
                $updateData['auto_renew'] = ! ($subscription->cancel_at_period_end ?? false);
                if ($status !== 'past_due') {
                    $updateData['grace_period_ends_at'] = null;
                }
            } else {
                $updateData['subscription_ends_at'] = Carbon::createFromTimestamp($subscription->current_period_end);
            }

            $sub->update($updateData);

            // Sync tenant operational status (only for organization subscriptions)
            if ($packageType === 'organization' && $sub->tenant_id) {
                $tenantStatus = in_array($status, ['active', 'past_due']) ? 'active' : 'expired';
                Tenant::where('id', $sub->tenant_id)->update(['status' => $tenantStatus]);
            }
        } catch (\Exception $e) {
            \Log::error('Error handling subscription update: '.$e->getMessage());
        }
    }

    protected function handleSubscriptionDeleted($subscription): void
    {
        try {
            $packageType = $subscription->metadata->package_type ?? 'organization';
            
            if ($packageType === 'marketplace') {
                $sub = MarketplaceSubscription::findByStripeSubscription($subscription->id);
            } else {
                $sub = OrganizationSubscription::findByStripeSubscription($subscription->id);
            }

            if ($sub) {
                $updateData = [
                    'status' => 'expired',
                    'cancelled_at' => now(),
                ];

                if ($packageType === 'marketplace') {
                    $updateData['auto_renew'] = false;
                    $updateData['grace_period_ends_at'] = null;
                }

                $sub->update($updateData);

                if ($packageType === 'organization' && $sub->tenant_id) {
                    Tenant::where('id', $sub->tenant_id)->update(['status' => 'expired']);
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error handling subscription deletion: '.$e->getMessage());
        }
    }

    protected function handleInvoicePaymentSucceeded($invoice): void
    {
        try {
            if (empty($invoice->subscription)) {
                return; // Not a subscription invoice
            }

            // Retrieve the subscription to get metadata
            $subscription = $this->stripe->subscriptions->retrieve($invoice->subscription);
            $packageType = $subscription->metadata->package_type ?? 'organization';

            if ($packageType === 'marketplace') {
                $sub = MarketplaceSubscription::findByStripeSubscription($invoice->subscription);
            } else {
                $sub = OrganizationSubscription::findByStripeSubscription($invoice->subscription);
            }

            if (! $sub) {
                \Log::warning('Subscription not found for Stripe sub: '.$invoice->subscription);
                return;
            }

            $expiryAttr = ($packageType === 'marketplace') ? 'ends_at' : 'subscription_ends_at';
            $updateData = [
                'status' => 'active',
                $expiryAttr => Carbon::createFromTimestamp($invoice->period_end),
            ];

            if ($packageType === 'marketplace') {
                $updateData['grace_period_ends_at'] = null;
            }

            $sub->update($updateData);

            if ($packageType === 'organization' && $sub->tenant_id) {
                Tenant::where('id', $sub->tenant_id)->update(['status' => 'active']);
            }

            \Log::info("Invoice payment succeeded: {$invoice->id} for {$packageType} subscription: {$invoice->subscription}");
        } catch (\Exception $e) {
            \Log::error('Error handling invoice payment succeeded: '.$e->getMessage());
        }
    }

    protected function handleInvoicePaymentFailed($invoice): void
    {
        try {
            if (empty($invoice->subscription)) {
                return;
            }

            // Retrieve the subscription for metadata
            $subscription = $this->stripe->subscriptions->retrieve($invoice->subscription);
            $packageType = $subscription->metadata->package_type ?? 'organization';

            if ($packageType === 'marketplace') {
                $sub = MarketplaceSubscription::findByStripeSubscription($invoice->subscription);
            } else {
                $sub = OrganizationSubscription::findByStripeSubscription($invoice->subscription);
            }

            if (! $sub) {
                \Log::warning('Subscription not found for Stripe sub: '.$invoice->subscription);
                return;
            }

            $updateData = ['status' => 'past_due'];

            if ($packageType === 'marketplace') {
                $updateData['grace_period_ends_at'] = now()->addDays((int) config('stripe.grace_period_days', 7));
            }

            $sub->update($updateData);

            \Log::warning("Invoice payment failed: {$invoice->id} for {$packageType} subscription: {$invoice->subscription}");
        } catch (\Exception $e) {
            \Log::error('Error handling invoice payment failed: '.$e->getMessage());
        }
    }

    protected function handleChargeRefunded($charge): void
    {
        try {
            if (! $charge->invoice) {
                return;
            }

            \Log::info("Charge refunded: {$charge->id} for invoice: {$charge->invoice}");
        } catch (\Exception $e) {
            \Log::error('Error handling charge refunded: '.$e->getMessage());
        }
    }
}
