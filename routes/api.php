<?php

use App\Http\Controllers\BuyerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MarketplacePaymentController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('frontend_auth')->get('/user', function (Request $request) {
    return $request->user();
});

// Role selection for users with multiple roles
Route::middleware('frontend_auth')->post('/select-role', [AuthController::class, 'selectRole']);

Route::middleware('frontend_auth')->group(function () {
    Route::get('/seller/properties', [SellerController::class, 'index']);
    Route::post('/seller/properties', [SellerController::class, 'store']);
    Route::put('/seller/properties/{id}', [SellerController::class, 'update']);
    Route::delete('/seller/properties/{id}', [SellerController::class, 'destroy']);
});

// Payment and Package Routes
Route::get('/buyer/properties', [BuyerController::class, 'getProperties']);

// Package subscription routes
Route::middleware('frontend_auth')->group(function () {
    // Payment intent creation
    Route::post('/payments/create-intent', [PaymentController::class, 'createPaymentIntent']);

    // Confirm payment and create tenant
    Route::post('/payments/confirm', [PaymentController::class, 'confirmPayment']);

    // Confirm upgrade payment
    Route::post('/payments/confirm-upgrade/{tenant}', [PaymentController::class, 'confirmUpgradePayment']);

    // Get subscription details
    Route::get('/payments/subscription', [PaymentController::class, 'getSubscription']);

    // Cancel subscription
    Route::post('/payments/cancel-subscription', [PaymentController::class, 'cancelSubscription']);

    // Get package prices
    Route::get('/payments/package/{package}/prices', [PaymentController::class, 'getPackagePrices']);

    // Marketplace subscriptions
    Route::get('/marketplace-packages/{role}', [MarketplacePaymentController::class, 'getPackagesByRole']);
    Route::post('/marketplace-packages/purchase', [MarketplacePaymentController::class, 'purchasePackage']);
    Route::post('/marketplace-packages/confirm', [MarketplacePaymentController::class, 'confirmSubscription']);
    Route::get('/marketplace-packages/subscription', [MarketplacePaymentController::class, 'getActiveSubscription']);
    Route::post('/marketplace-packages/cancel-subscription', [MarketplacePaymentController::class, 'cancelSubscription']);
});

// Stripe webhook (no authentication needed)
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handleWebhook']);
