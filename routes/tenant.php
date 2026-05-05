<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrgUserController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

Route::middleware(['web'])->group(function () {
    // Tenant-specific Auth
    Route::post('/api/login', [AuthController::class, 'login']);
    Route::post('/api/logout', [AuthController::class, 'logout'])->middleware('auth');
    Route::get('/api/user', [AuthController::class, 'me'])->middleware('frontend_auth');
    Route::post('/api/user/signup', [AuthController::class, 'registerUser']);
    Route::post('/api/verify-otp', [AuthController::class, 'verifyOtp']);

    // Organization User Management (Owner only)
    Route::middleware(['auth', 'permission:manage_users'])->group(function () {
        Route::get('/api/org-users', [OrgUserController::class, 'index']);
        Route::post('/api/org-users', [OrgUserController::class, 'store']);
        Route::put('/api/org-users/{id}', [OrgUserController::class, 'update']);
        Route::delete('/api/org-users/{id}', [OrgUserController::class, 'destroy']);
        Route::get('/api/org-users/roles', [OrgUserController::class, 'roles']);

        // User Invitations
        Route::post('/api/invitations', [InvitationController::class, 'invite']);
        Route::get('/api/invitations', [InvitationController::class, 'list']);
        Route::delete('/api/invitations/{id}', [InvitationController::class, 'cancel']);
    });

    // Accept invitation (public)
    Route::post('/api/invitations/accept/{token}', [InvitationController::class, 'accept']);

    // Seller Routes (Seller role)
    Route::middleware('frontend_auth')->group(function () {
        Route::get('/api/seller/properties', [SellerController::class, 'index'])
            ->middleware('permission:view_properties');
        Route::post('/api/seller/properties', [SellerController::class, 'store'])
            ->middleware('permission:manage_properties');
        Route::put('/api/seller/properties/{id}', [SellerController::class, 'update'])
            ->middleware('permission:manage_properties');
        Route::delete('/api/seller/properties/{id}', [SellerController::class, 'destroy'])
            ->middleware('permission:manage_properties');
    });

    // Vendor Routes (Vendor role)
    Route::middleware('frontend_auth')->group(function () {
        Route::get('/api/vendor/services', [VendorController::class, 'index'])
            ->middleware('permission:view_services');
        Route::post('/api/vendor/services', [VendorController::class, 'store'])
            ->middleware('permission:manage_services');
        Route::put('/api/vendor/services/{id}', [VendorController::class, 'update'])
            ->middleware('permission:manage_services');
        Route::delete('/api/vendor/services/{id}', [VendorController::class, 'destroy'])
            ->middleware('permission:manage_services');
        Route::get('/api/service-categories', [VendorController::class, 'categories']);
    });

    // Buyer Routes
    Route::get('/api/buyer/properties', [BuyerController::class, 'getProperties'])
        ->middleware('permission:view_properties');
    Route::get('/api/buyer/services', [BuyerController::class, 'getServices'])
        ->middleware('permission:view_services');

    Route::middleware('auth')->group(function () {
        Route::post('/api/buyer/orders', [BuyerController::class, 'createOrder'])
            ->middleware('permission:create_orders');
    });

    // Organization Settings and Upgrade Routes
    Route::middleware('auth')->group(function () {
        Route::get('/org/settings', [OrganizationController::class, 'settings'])->name('org.settings');
        Route::post('/org/upgrade', [OrganizationController::class, 'upgrade'])->name('org.upgrade');
    });
});
