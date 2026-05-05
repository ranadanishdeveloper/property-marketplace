<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_billing_histories', function (Blueprint $table) {
            $table->id();
            $table->uuid('organization_id');
            $table->uuid('user_id')->nullable();
            $table->unsignedBigInteger('package_id');
            $table->string('stripe_payment_intent_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('AED');
            $table->enum('status', ['success', 'failed', 'pending', 'cancelled'])->default('pending');
            $table->date('billing_start_date')->nullable();
            $table->date('billing_end_date')->nullable();
            $table->string('payment_method')->nullable()->default('stripe');
            $table->string('invoice_number')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->foreign('organization_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('package_id')->references('id')->on('organization_packages')->onDelete('restrict');
            $table->index('organization_id');
            $table->index('user_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_billing_histories');
    }
};
