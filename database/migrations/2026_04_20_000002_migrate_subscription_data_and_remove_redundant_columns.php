<?php

use App\Models\OrganizationSubscription;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ─────────────────────────────────────────────────────────────────
        // STEP 1: Migrate existing subscription data into the new table.
        // For each tenant, create one OrganizationSubscription row sourced
        // from users (stripe_customer_id, stripe_subscription_id,
        // payment_status, package_id) and tenants (stripe_subscription_id,
        // subscription_ends_at, package_id / status).
        // ─────────────────────────────────────────────────────────────────
        $tenants = DB::table('tenants')
            ->join('users', 'tenants.owner_id', '=', 'users.id')
            ->select(
                'tenants.id as tenant_id',
                'tenants.owner_id as user_id',
                'tenants.package_id',
                'users.stripe_customer_id',
                DB::raw('COALESCE(tenants.stripe_subscription_id, users.stripe_subscription_id) as stripe_subscription_id'),
                'tenants.status as tenant_status',
                'users.payment_status',
                'tenants.subscription_ends_at',
                'tenants.created_at'
            )
            ->get();

        foreach ($tenants as $row) {
            // Map legacy statuses to the new enum
            $status = match (true) {
                $row->payment_status === 'active' && $row->tenant_status === 'active' => 'active',
                $row->payment_status === 'cancelled' || $row->tenant_status === 'expired' => 'cancelled',
                $row->payment_status === 'expired'  => 'expired',
                default                             => 'pending',
            };

            DB::table('organization_subscriptions')->insertOrIgnore([
                'tenant_id'              => $row->tenant_id,
                'user_id'                => $row->user_id,
                'package_id'             => $row->package_id,
                'stripe_customer_id'     => $row->stripe_customer_id,
                'stripe_subscription_id' => $row->stripe_subscription_id,
                'status'                 => $status,
                'subscription_starts_at' => $row->created_at,
                'subscription_ends_at'   => $row->subscription_ends_at,
                'payment_method'         => 'stripe',
                'currency'               => 'AED',
                'created_at'             => now(),
                'updated_at'             => now(),
            ]);
        }

        // ─────────────────────────────────────────────────────────────────
        // STEP 2: Drop redundant subscription columns from `users`.
        // ─────────────────────────────────────────────────────────────────
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['package_id']);
            $table->dropColumn([
                'stripe_customer_id',
                'stripe_subscription_id',
                'payment_status',
                'package_id',
            ]);
        });

        // ─────────────────────────────────────────────────────────────────
        // STEP 3: Drop redundant subscription columns from `tenants`.
        // ─────────────────────────────────────────────────────────────────
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropForeign(['package_id']);
            $table->dropColumn([
                'stripe_subscription_id',
                'subscription_ends_at',
                'package_id',
            ]);
        });
    }

    public function down(): void
    {
        // ─── Restore columns to `tenants` ───────────────────────────────
        Schema::table('tenants', function (Blueprint $table) {
            $table->foreignId('package_id')
                ->nullable()
                ->constrained('organization_packages')
                ->onDelete('cascade');
            $table->timestamp('subscription_ends_at')->nullable();
            $table->string('stripe_subscription_id')->nullable();
        });

        // ─── Restore columns to `users` ─────────────────────────────────
        Schema::table('users', function (Blueprint $table) {
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->enum('payment_status', ['pending', 'active', 'expired', 'cancelled'])->default('pending');
            $table->foreignId('package_id')
                ->nullable()
                ->constrained('organization_packages')
                ->onDelete('set null');
        });

        // ─── Restore data from organization_subscriptions ───────────────
        $subs = DB::table('organization_subscriptions')->get();

        foreach ($subs as $sub) {
            if ($sub->tenant_id) {
                DB::table('tenants')
                    ->where('id', $sub->tenant_id)
                    ->update([
                        'package_id'             => $sub->package_id,
                        'subscription_ends_at'   => $sub->subscription_ends_at,
                        'stripe_subscription_id' => $sub->stripe_subscription_id,
                    ]);
            }

            DB::table('users')
                ->where('id', $sub->user_id)
                ->update([
                    'stripe_customer_id'     => $sub->stripe_customer_id,
                    'stripe_subscription_id' => $sub->stripe_subscription_id,
                    'payment_status'         => $sub->status,
                    'package_id'             => $sub->package_id,
                ]);
        }
    }
};
