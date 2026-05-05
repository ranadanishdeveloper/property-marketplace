<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrganizationPackageController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\VendorController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// Central Auth
Route::post('/api/login', [AuthController::class, 'login']);
Route::post('/api/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/api/user', [AuthController::class, 'me'])->middleware('auth');
Route::post('/api/signup', [AuthController::class, 'register']);
Route::post('/api/user/signup', [AuthController::class, 'registerUser']);
Route::post('/api/user/check-email', [AuthController::class, 'checkEmail']);
Route::post('/api/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/api/select-organization', [AuthController::class, 'selectTenant'])->middleware('auth');

// Named login route for Laravel's internal redirections
Route::get('/login', function () {
    return view('welcome');
})->name('login');
Route::post('/login', [AuthController::class, 'login']);

// Central Organization Management
Route::middleware('auth')->group(function () {
    Route::get('/api/organization-packages', [OrganizationPackageController::class, 'index']);
    Route::get('/api/organizations', [OrganizationController::class, 'index']);
    Route::post('/api/organizations', [OrganizationController::class, 'store']);
    Route::delete('/api/organizations/{id}', [OrganizationController::class, 'destroy'])->name('api.organizations.destroy');

});

// Super Admin Routes (Blade)
Route::get('/admin/login', function () {
    if (Auth::check() && Auth::user()->is_super_admin) {
        return redirect()->route('admin.dashboard');
    }

    return view('admin.login');
})->name('admin.login');

Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [SuperAdminController::class, 'dashboardBlade'])->name('admin.dashboard');
    Route::get('/organizations', [SuperAdminController::class, 'organizationsIndex'])->name('admin.organizations.index');
    Route::get('/organizations/{id}', [SuperAdminController::class, 'organizationsShow'])->name('admin.organizations.show');
    Route::patch('/organizations/{id}/toggle-status', [SuperAdminController::class, 'toggleOrganizationStatus'])->name('admin.organizations.toggle-status');
    Route::get('/users', [SuperAdminController::class, 'usersIndex'])->name('admin.users.index');
    Route::get('/users/{id}', [SuperAdminController::class, 'usersShow'])->name('admin.users.show');
    Route::patch('/users/{id}/toggle-status', [SuperAdminController::class, 'toggleUserStatus'])->name('admin.users.toggle-status');
    Route::get('/packages', [SuperAdminController::class, 'packagesIndex'])->name('admin.packages.index');
    Route::get('/packages/create', [SuperAdminController::class, 'packagesCreate'])->name('admin.packages.create');
    Route::post('/packages', [SuperAdminController::class, 'packagesStore'])->name('admin.packages.store');
    Route::get('/packages/{id}/edit', [SuperAdminController::class, 'packagesEdit'])->name('admin.packages.edit');
    Route::put('/packages/{id}', [SuperAdminController::class, 'packagesUpdate'])->name('admin.packages.update');
    Route::delete('/packages/{id}', [SuperAdminController::class, 'packagesDelete'])->name('admin.packages.delete');


    // API routes for super admin (still needed for some functionality)
    Route::get('/api/dashboard', [SuperAdminController::class, 'dashboard']);
    Route::get('/api/organizations', [SuperAdminController::class, 'allOrganizations']);
    Route::get('/api/organizations/{id}', [SuperAdminController::class, 'showOrganization']);
    Route::put('/api/organizations/{id}', [SuperAdminController::class, 'updateOrganization']);
    Route::delete('/api/organizations/{id}', [SuperAdminController::class, 'deleteOrganization']);
    Route::get('/api/packages', [SuperAdminController::class, 'allPackages']);
    Route::post('/api/packages', [SuperAdminController::class, 'createPackage']);
    Route::put('/api/packages/{id}', [SuperAdminController::class, 'updatePackage']);
    Route::delete('/api/packages/{id}', [SuperAdminController::class, 'deletePackage']);
    Route::get('/api/users', [SuperAdminController::class, 'allUsers']);
    Route::post('/api/impersonate/{userId}', [SuperAdminController::class, 'impersonate']);
});

// Organization Admin Dashboard (Blade)
Route::middleware(['auth', 'initialize_org_tenancy'])->prefix('{tenant}/org')->group(function () {
    Route::get('/dashboard', [OrganizationController::class, 'dashboard'])->name('org.dashboard');
    Route::get('/services', [OrganizationController::class, 'servicesBlade'])->name('org.services');
    Route::get('/properties', [OrganizationController::class, 'propertiesBlade'])->name('org.properties');
    Route::get('/users', [OrganizationController::class, 'usersBlade'])->name('org.users');
    Route::get('/subscription', [OrganizationController::class, 'subscription'])->name('org.subscription');
    Route::get('/billing', [OrganizationController::class, 'billing'])->name('org.billing');
    Route::post('/upgrade', [OrganizationController::class, 'upgrade'])->name('org.upgrade');

    // Status Updates
    Route::patch('/services/{id}/status', [OrganizationController::class, 'updateServiceStatus'])->name('org.services.status');
    Route::patch('/properties/{id}/status', [OrganizationController::class, 'updatePropertyStatus'])->name('org.properties.status');
    Route::patch('/users/{id}/status', [OrganizationController::class, 'updateUserStatus'])->name('org.users.status');

    // Marketplace Packages Management
    Route::get('/marketplace-packages', [\App\Http\Controllers\Organization\MarketplacePackageController::class, 'index'])->name('org.marketplace-packages.index');
    Route::get('/marketplace-packages/create', [\App\Http\Controllers\Organization\MarketplacePackageController::class, 'create'])->name('org.marketplace-packages.create');
    Route::post('/marketplace-packages', [\App\Http\Controllers\Organization\MarketplacePackageController::class, 'store'])->name('org.marketplace-packages.store');
    Route::get('/marketplace-packages/{id}/edit', [\App\Http\Controllers\Organization\MarketplacePackageController::class, 'edit'])->name('org.marketplace-packages.edit');
    Route::put('/marketplace-packages/{id}', [\App\Http\Controllers\Organization\MarketplacePackageController::class, 'update'])->name('org.marketplace-packages.update');
    Route::delete('/marketplace-packages/{id}', [\App\Http\Controllers\Organization\MarketplacePackageController::class, 'destroy'])->name('org.marketplace-packages.delete');
    Route::patch('/marketplace-packages/{id}/toggle-status', [\App\Http\Controllers\Organization\MarketplacePackageController::class, 'toggleStatus'])->name('org.marketplace-packages.toggle-status');
});

use App\Models\Tenant;

// Tenant Validation Route for Frontend
Route::get('/api/check-tenant/{tenant}', function ($tenant) {
    if (Tenant::where('id', $tenant)->exists()) {
        return response()->json(['valid' => true]);
    }

    return response()->json(['valid' => false], 404);
});

// Role switching for users with multiple roles
Route::post('/{tenant}/api/switch-role', [AuthController::class, 'switchRole'])->name('switch-role');

// Tenant seller dashboard (Blade)
Route::get('/{tenant}/seller/properties', function (string $tenant) {
    return redirect()->route('seller.dashboard', ['tenant' => $tenant]);
});
Route::get('/{tenant}/seller/dashboard', [SellerController::class, 'dashboard'])->name('seller.dashboard');
Route::post('/{tenant}/seller/dashboard/properties', [SellerController::class, 'storeFromDashboard'])->name('seller.dashboard.properties.store');
Route::put('/{tenant}/seller/dashboard/properties/{id}', [SellerController::class, 'updateFromDashboard'])->name('seller.dashboard.properties.update');
Route::delete('/{tenant}/seller/dashboard/properties/{id}', [SellerController::class, 'destroyFromDashboard'])->name('seller.dashboard.properties.destroy');

// Tenant seller add property page
Route::get('/{tenant}/seller/add-property', [SellerController::class, 'addProperty'])->name('seller.add-property');
Route::post('/{tenant}/seller/add-property', [SellerController::class, 'storeProperty'])->name('seller.add-property.store');

// Tenant seller my listings page
Route::get('/{tenant}/seller/my-listings', [SellerController::class, 'myListings'])->name('seller.my-listings');
Route::delete('/{tenant}/seller/my-listings/{id}', [SellerController::class, 'destroyProperty'])->name('seller.my-listings.destroy');

// Tenant seller edit property page
Route::get('/{tenant}/seller/edit-property/{id}', [SellerController::class, 'editProperty'])->name('seller.edit-property');
Route::put('/{tenant}/seller/edit-property/{id}', [SellerController::class, 'updateProperty'])->name('seller.edit-property.update');
Route::delete('/{tenant}/seller/edit-property/{id}', [SellerController::class, 'destroyProperty'])->name('seller.edit-property.destroy');

// Seller Subscription
Route::get('/{tenant}/seller/subscription', [SellerController::class, 'subscription'])->name('seller.subscription');

// Tenant vendor dashboard (Blade)
Route::prefix('/{tenant}/vendor')->group(function () {
    Route::get('/services', function (string $tenant) {
        return redirect()->route('vendor.dashboard', ['tenant' => $tenant]);
    });

    Route::get('/dashboard', [VendorController::class, 'dashboard'])->name('vendor.dashboard');
    Route::post('/dashboard/services', [VendorController::class, 'storeFromDashboard'])->name('vendor.dashboard.services.store');
    Route::put('/dashboard/services/{id}', [VendorController::class, 'updateFromDashboard'])->name('vendor.dashboard.services.update');
    Route::delete('/dashboard/services/{id}', [VendorController::class, 'destroyFromDashboard'])->name('vendor.dashboard.services.destroy');

    // Vendor Subscription
    Route::get('/subscription', [VendorController::class, 'subscription'])->name('vendor.subscription');
});

// Tenant buyer dashboard (Blade)
Route::prefix('/{tenant}/buyer')->group(function () {
    Route::get('/dashboard', [BuyerController::class, 'dashboard'])->name('buyer.dashboard');
    Route::get('/properties', [BuyerController::class, 'properties'])->name('buyer.properties');
    Route::get('/services', [BuyerController::class, 'services'])->name('buyer.services');
    Route::get('/orders', [BuyerController::class, 'orders'])->name('buyer.orders');

    // Buyer Subscription
    Route::get('/subscription', [BuyerController::class, 'subscription'])->name('buyer.subscription');
});

// Tenant dashboard logout for Blade workspaces
Route::post('/{tenant}/dashboard/logout', function (Request $request, string $tenant) {
    $user = $request->user() ?: auth()->guard('web')->user();

    if ($user) {
        $user->tokens()->delete();
    }

    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->to("/{$tenant}");
})->name('tenant.dashboard.logout');

// Tenant-scoped public file access for uploaded assets stored in tenant storage.
Route::get('/{tenant}/storage/{path}', function (Request $request, string $tenant, string $path) {
    $normalizedPath = ltrim($path, '/');
    $storageRoot = realpath(storage_path('app/public'));

    abort_if($storageRoot === false, 404);

    $resolvedPath = realpath($storageRoot.DIRECTORY_SEPARATOR.$normalizedPath);

    abort_if($resolvedPath === false, 404);
    abort_unless(Str::startsWith($resolvedPath, $storageRoot), 404);

    return response()->file($resolvedPath);
})->where('path', '.*')->name('tenant.storage');

// Catch-all for Vue app
Route::get('/{any?}', function () {
    return view('welcome');
})->where('any', '^(?!api(?:/|$))(?!sanctum(?:/|$))(?![^/]+/api(?:/|$)).*');
