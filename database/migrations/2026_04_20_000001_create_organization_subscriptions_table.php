<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_subscriptions', function (Blueprint $table) {
            $table->id();

            // References
            $table->string('tenant_id')->nullable(); // nullable for pending (pre-tenant-creation) records
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('package_id')->constrained('organization_packages')->onDelete('restrict');

            // Stripe identifiers
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable()->unique();

            // Subscription state
            $table->enum('status', ['pending', 'active', 'past_due', 'expired', 'cancelled'])->default('pending');
            $table->timestamp('subscription_starts_at')->nullable();
            $table->timestamp('subscription_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            // Payment metadata
            $table->string('payment_method')->default('stripe');
            $table->string('currency', 3)->default('AED');

            $table->timestamps();

            // Foreign key to tenants (nullable, so we use a manual constraint)
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');

            // Indexes for common lookups
            $table->index('tenant_id');
            $table->index('user_id');
            $table->index('stripe_subscription_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_subscriptions');
    }
};
