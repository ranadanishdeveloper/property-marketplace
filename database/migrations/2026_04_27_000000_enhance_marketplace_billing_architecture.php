<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('marketplace_packages', function (Blueprint $table) {
            if (! Schema::hasColumn('marketplace_packages', 'stripe_product_id')) {
                $table->string('stripe_product_id')->nullable()->after('stripe_price_id');
            }
        });

        Schema::table('marketplace_subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('marketplace_subscriptions', 'stripe_customer_id')) {
                $table->string('stripe_customer_id')->nullable()->after('package_id');
            }

            if (! Schema::hasColumn('marketplace_subscriptions', 'auto_renew')) {
                $table->boolean('auto_renew')->default(true)->after('status');
            }

            if (! Schema::hasColumn('marketplace_subscriptions', 'grace_period_ends_at')) {
                $table->timestamp('grace_period_ends_at')->nullable()->after('ends_at');
            }

            if (! Schema::hasColumn('marketplace_subscriptions', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('grace_period_ends_at');
            }

            if (! Schema::hasColumn('marketplace_subscriptions', 'payment_method')) {
                $table->string('payment_method')->nullable()->after('cancelled_at');
            }

            if (! Schema::hasColumn('marketplace_subscriptions', 'currency')) {
                $table->string('currency', 10)->nullable()->after('payment_method');
            }
        });

        DB::table('marketplace_packages')->update(['interval' => 'month']);
        DB::table('marketplace_packages')
            ->where('price', 0)
            ->update(['is_free' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marketplace_subscriptions', function (Blueprint $table) {
            $columns = [
                'stripe_customer_id',
                'auto_renew',
                'grace_period_ends_at',
                'cancelled_at',
                'payment_method',
                'currency',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('marketplace_subscriptions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('marketplace_packages', function (Blueprint $table) {
            if (Schema::hasColumn('marketplace_packages', 'stripe_product_id')) {
                $table->dropColumn('stripe_product_id');
            }
        });
    }
};
