<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\BuyerProfile;
use App\Models\OrganizationPackage;
use App\Models\Role;
use App\Models\SellerProfile;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VendorProfile;
use App\Services\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Stancl\Tenancy\Tenancy;

class AuthController extends Controller
{
    private function rejectInvalidPortalAccess(Request $request, User $user, bool $isTenant)
    {
        $portal = $request->input('portal');

        if ($isTenant) {
            if ($portal !== 'tenant_user') {
                return response()->json([
                    'message' => 'Please use the organization user login page for buyer, seller, and vendor accounts.',
                ], 403);
            }

            if ($user->is_super_admin) {
                return response()->json([
                    'message' => 'Super admins cannot access tenant user login. Use the super admin login page.',
                ], 403);
            }

            return null;
        }

        if ($portal === 'super_admin') {
            if (! $user->is_super_admin) {
                return response()->json([
                    'message' => 'Only super admin users can sign in from this page.',
                ], 403);
            }

            return null;
        }

        if ($portal === 'org_admin') {
            if ($user->is_super_admin) {
                return response()->json([
                    'message' => 'Super admin users must sign in from the super admin login page.',
                ], 403);
            }

            // Marketplace users (Seller, Vendor, Buyer) who don't own an organization 
            // should not be able to log in from the global organization admin portal.
            if ($user->ownedTenants()->count() === 0) {
                return response()->json([
                    'message' => 'This portal is for organization owners. Please use the login link provided by your organization for marketplace access.',
                ], 403);
            }

            return null;
        }

        return response()->json([
            'message' => 'Invalid login portal. Please use the correct login page.',
        ], 403);
    }

    // ──────────────────────────────────────────────────────────────
    // CENTRAL: Register a new Organisation (creates a Tenant + DB)
    // POST /api/signup  (central domain only)
    // ──────────────────────────────────────────────────────────────
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
            'org_name' => ['required', 'string', 'max:255'],
            'portal' => ['nullable', 'in:org_admin'],
        ]);

        try {
            // 1. Check if user already exists
            $user = User::where('email', $validated['email'])->first();
            $isNewUser = ! $user;

            if ($user) {
                // Verify password if user exists
                if (! Hash::check($validated['password'], $user->password)) {
                    return response()->json([
                        'message' => 'This email is already registered. Please provide the correct password to add another organization.',
                    ], 422);
                }

                // Check organization limit based on user's package
                $currentCount = $user->ownedTenants()->count();
                $maxAllowed = $user->max_organizations;

                if ($currentCount >= $maxAllowed) {
                    return response()->json([
                        'message' => "You have reached your current plan limit ($maxAllowed organizations). Please upgrade your plan to add more.",
                    ], 422);
                }
            } else {
                // Create the central user (org owner lives in central DB)
                $user = User::create([
                    'name'     => $validated['name'],
                    'email'    => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);
            }

            // 3. Get or create free package for the organization
            $freePackage = OrganizationPackage::where('name', 'Free Plan')->first();
            if (! $freePackage) {
                $freePackage = OrganizationPackage::create([
                    'name' => 'Free Plan',
                    'price' => 0,
                    'max_organizations' => 1,
                    'features' => 'One Organization, Standard Dashboard',
                ]);
            }

            // 4. Build a unique slug for the tenant ID
            $slug = Str::slug($validated['org_name']);
            if (Tenant::where('id', $slug)->exists()) {
                $slug = $slug . '-' . Str::random(4);
            }

            // 5. Create the Tenant record
            $tenant = Tenant::create([
                'id'       => $slug,
                'name'     => $validated['org_name'],
                'owner_id' => $user->id,
                'status'   => 'active',
            ]);

            // 6. Record the subscription in the central organization_subscriptions table
            // Defaulting to 1 month for the free plan
            \App\Models\OrganizationSubscription::on('central')->create([
                'tenant_id'              => $tenant->id,
                'user_id'                => $user->id,
                'package_id'             => $freePackage->id,
                'status'                 => 'active',
                'subscription_starts_at' => Carbon::now(),
                'subscription_ends_at'   => Carbon::now()->addMonth(),
                'payment_method'         => 'free',
                'currency'               => 'AED',
            ]);

            // 5. Assign a subdomain
            $domain = $slug . '.localhost';
            $tenant->domains()->create(['domain' => $domain]);

            // 6. Generate OTP for email verification (ONLY for new users)
            if ($isNewUser) {
                $otp = rand(100000, 999999);
                $user->otp_code = $otp;
                $user->otp_expires_at = Carbon::now()->addMinutes(10);
                $user->save();
            }

            // 7. Mirror the owner into the tenant's own users table with owner role
            $tenantPassword = $user->getAttributes()['password'];
            $tenant->run(function () use ($user, $tenantPassword, $isNewUser) {
                $tenantUser = User::updateOrCreate(
                    ['email' => $user->email],
                    [
                        'name' => $user->name,
                        'password' => $tenantPassword,
                        'is_super_admin' => false,
                        'email_verified_at' => $isNewUser ? null : Carbon::now(),
                    ]
                );

                // Assign owner role via RBAC
                $ownerRole = Role::where('slug', 'owner')->first();
                if ($ownerRole && ! $tenantUser->roles()->where('roles.id', $ownerRole->id)->exists()) {
                    $tenantUser->roles()->attach($ownerRole->id);
                }
            });

            // 8. Handle post-registration flow
            if ($isNewUser) {
                // Send OTP email (non-blocking)
                try {
                    Mail::to($user->email)->send(new OtpMail($otp));
                } catch (\Exception $e) {
                    // Log but don't fail
                }

                return response()->json([
                    'message' => 'Organisation created. Please verify your email with the OTP sent.',
                    'otp_required' => true,
                    'email' => $user->email,
                    'tenant_id' => $tenant->id,
                    'domain' => $domain,
                    'is_existing_user' => false,
                ], 201);
            } else {
                // For existing users, log them in immediately and redirect
                Auth::login($user);
                $request->session()->regenerate();
                // Store in session for InitializeOrgTenancy middleware
                session(['selected_tenant_id' => $tenant->id]);

                return response()->json([
                    'message' => 'Organisation created successfully.',
                    'otp_required' => false,
                    'email' => $user->email,
                    'tenant_id' => $tenant->id,
                    'domain' => $domain,
                    'redirect_url' => '/' . $tenant->id . '/org/dashboard',
                    'is_existing_user' => true,
                ], 201);
            }
        } catch (\Exception $e) {
            // Manual rollback due to MySQL DDL implicit commits
            // Only delete user if it was newly created in this request
            if (isset($user) && $user->wasRecentlyCreated) {
                $user->delete();
            }
            if (isset($tenant)) {
                $tenant->delete();
            }

            return response()->json([
                'message' => 'Failed to register organisation.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // ──────────────────────────────────────────────────────────────
    // TENANT: Register a marketplace user (buyer / seller / vendor)
    // POST /api/user/signup  (tenant subdomain only)
    // ──────────────────────────────────────────────────────────────
    public function registerUser(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required_unless:existing_user,true', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'password' => ['required_unless:existing_user,true', 'nullable', 'string', 'min:6'],
            'role' => ['required', 'in:buyer,seller,vendor'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'portal' => ['nullable', 'in:tenant_user'],
        ]);

        // Check if tenancy is initialized - this endpoint should be accessed via tenant subdomain
        if (! app(Tenancy::class)->initialized) {
            return response()->json([
                'message' => 'Invalid organization. Please access through your organization domain.',
            ], 422);
        }

        // Get current tenant ID
        $tenantId = app(Tenancy::class)->tenant->id;

        DB::beginTransaction();

        try {
            // 1. Always check the central database first to ensure we have a global identity
            $centralUser = User::on('central')->where('email', $validated['email'])->first();
            
            // 2. Check if user exists in the current tenant database
            $user = User::where('email', $validated['email'])->first();

            if ($centralUser) {
                // If user exists centrally but not in tenant, mirror them now
                if (!$user) {
                    $user = User::create([
                        'name' => $centralUser->name,
                        'email' => $centralUser->email,
                        'password' => $centralUser->getAttributes()['password'],
                        'email_verified_at' => $centralUser->email_verified_at,
                    ]);
                }

                // Verify password for existing users adding new roles
                if ($user->buyerProfile || $user->sellerProfile || $user->vendorProfile) {
                    if (! $request->filled('password')) {
                        DB::rollBack();
                        return response()->json([
                            'message' => 'You already have an account. Please provide your password to add another role.',
                        ], 422);
                    }

                    if (! Hash::check($request->password, $user->password)) {
                        DB::rollBack();
                        return response()->json([
                            'message' => 'Incorrect password. Please provide the correct password to add another role.',
                        ], 422);
                    }
                }

                // Check if user already has this role in this tenant
                if ($validated['role'] === 'vendor' && $user->vendorProfile) {
                    DB::rollBack();
                    return response()->json(['message' => 'This user already has a vendor profile. Please login instead.'], 422);
                }
                if ($validated['role'] === 'seller' && $user->sellerProfile) {
                    DB::rollBack();
                    return response()->json(['message' => 'This user already has a seller profile. Please login instead.'], 422);
                }
                if ($validated['role'] === 'buyer' && $user->buyerProfile) {
                    DB::rollBack();
                    return response()->json(['message' => 'This user already has a buyer profile. Please login instead.'], 422);
                }
            } else {
                // Create brand new user in both databases
                $hashedPassword = Hash::make($validated['password']);
                $now = Carbon::now();

                $centralUser = User::on('central')->create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $hashedPassword,
                    'email_verified_at' => $now,
                ]);

                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $hashedPassword,
                    'email_verified_at' => $now,
                ]);
            }

            $existingUser = (bool)$centralUser->wasRecentlyCreated === false;

            // Create role-based profile (only in tenant context)
            if ($validated['role'] === 'vendor' && ! $user->vendorProfile) {
                VendorProfile::create([
                    'user_id' => $user->id,
                    'company_name' => $validated['company_name'] ?? $validated['name'],
                    'description' => '',
                    'status' => 'active',
                ]);
            } elseif ($validated['role'] === 'seller' && ! $user->sellerProfile) {
                SellerProfile::create([
                    'user_id' => $user->id,
                    'company_name' => $validated['company_name'] ?? $validated['name'],
                    'description' => '',
                    'status' => 'active',
                ]);
            } elseif ($validated['role'] === 'buyer' && ! $user->buyerProfile) {
                BuyerProfile::create([
                    'user_id' => $user->id,
                    'status' => 'active',
                ]);
            }

            // Assign role (only in tenant context)
            $role = Role::where('slug', $validated['role'])->first();
            if ($role && ! $user->roles()->where('role_id', $role->id)->exists()) {
                $user->roles()->attach($role->id);
            }

            // Activate free plan for the user's role
            // CRITICAL: We pass $centralUser to ensure user_id matches the central database's foreign key
            $subscriptionService = new SubscriptionService();
            $subscription = $subscriptionService->activateFreePlan($centralUser, $validated['role'], $tenantId);

            if (!$subscription) {
                \Log::warning("Failed to activate free plan for user {$user->id}, role {$validated['role']}");
            }

            DB::commit();

            // Create Sanctum token for API authentication
            $token = $user->createToken('auth-token')->plainTextToken;

            // Log the user into the web session for Blade dashboards
            Auth::login($user);
            $request->session()->regenerate();
            $user->setActiveRole($validated['role']);

            $user->role = $validated['role'];
            $user->makeHidden('roles');

            // Get tenant info for frontend redirect
            $tenantId = app(Tenancy::class)->tenant->id;

            return response()->json([
                'message' => 'Account ' . ($existingUser ? 'updated' : 'created') . ' successfully.',
                'user' => $user,
                'token' => $token,
                'tenant_id' => $tenantId,
            ], $existingUser ? 200 : 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to register user.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // ──────────────────────────────────────────────────────────────
    // SHARED: Login (works on both central and tenant domains)
    // ──────────────────────────────────────────────────────────────
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'portal' => ['required', 'in:org_admin,super_admin,tenant_user'],
        ]);

        // Check if we're in tenant context
        $isTenant = app(Tenancy::class)->initialized;

        // Query user from appropriate database (tenant or central)
        $user = $isTenant
            ? User::where('email', $credentials['email'])->first()
            : User::where('email', $credentials['email'])->first();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The provided credentials do not match our records.',
                ], 401);
            }

            return back()->withErrors(['email' => 'The provided credentials do not match our records.']);
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The provided credentials do not match our records.',
                ], 401);
            }

            return back()->withErrors(['email' => 'The provided credentials do not match our records.']);
        }

        if ($portalError = $this->rejectInvalidPortalAccess($request, $user, $isTenant)) {
            if ($request->expectsJson()) {
                return $portalError;
            }

            return back()->withErrors(['email' => $portalError->getData()->message]);
        }

        $isSuperAdmin = $user->is_super_admin;

        // OTP check only for non-super-admin org owners on central domain
        // (i.e., user has no email_verified_at yet)
        if (! $isSuperAdmin && is_null($user->email_verified_at)) {
            $otp = rand(100000, 999999);
            $user->otp_code = $otp;
            $user->otp_expires_at = Carbon::now()->addMinutes(10);
            $user->save();

            try {
                Mail::to($user->email)->send(new OtpMail($otp));
            } catch (\Exception $e) {
                // log
            }

            return response()->json([
                'message' => 'Your email is not verified. OTP sent to your email.',
                'otp_required' => true,
                'email' => $user->email,
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Create Sanctum token for API authentication
        $token = $user->createToken('auth-token')->plainTextToken;

        $hasMultipleTenants = false;
        $ownedTenants = [];
        $tenantId = null;

        // Determine available roles and current role
        if ($isSuperAdmin) {
            $user->role = 'super_admin';
            $availableRoles = ['super_admin'];
            $hasMultipleRoles = false;
        } else {
            if (tenant()) {
                // On tenant domain the user may have multiple roles
                $availableRoles = $user->getAvailableRoles();
                $hasMultipleRoles = $user->hasMultipleRoles();

                // If user has multiple roles, don't set a single role yet - let frontend handle selection
                if ($hasMultipleRoles) {
                    $user->role = null;
                } else {
                    // Single role - set it
                    $user->role = $availableRoles[0] ?? 'buyer';
                }
                $tenantId = tenant()->id;
            } else {
                // Central domain: user is an admin (organization owner)
                $user->role = 'owner';
                $availableRoles = ['owner'];
                $hasMultipleRoles = false;

                // Check if user owns multiple organizations
                $ownedTenantsList = $user->ownedTenants()->with('domains')->get();
                if ($ownedTenantsList->count() > 1) {
                    $hasMultipleTenants = true;
                    $ownedTenants = $ownedTenantsList->map(function ($tenant) {
                        return [
                            'id' => $tenant->id,
                            'name' => $tenant->name,
                            'domain' => $tenant->domains->first()?->domain,
                        ];
                    });
                } else {
                    $tenantId = $ownedTenantsList->first()?->id;
                }
            }
        }

        if (! $request->expectsJson()) {
            if ($isSuperAdmin) {
                return redirect()->route('admin.dashboard');
            }
            if ($user->role === 'owner') {
                $tenant = $user->ownedTenants()->first();

                return $tenant
                    ? redirect()->route('org.dashboard', ['tenant' => $tenant->id])
                    : redirect()->to('/');
            }
            // Add more redirects as needed for other roles
        }

        return response()->json([
            'user' => $user,
            'token' => $token,
            'tenant_id' => $tenantId,
            'available_roles' => $availableRoles,
            'has_multiple_roles' => $hasMultipleRoles,
            'role_selection_required' => $hasMultipleRoles,
            'has_multiple_tenants' => $hasMultipleTenants,
            'owned_tenants' => $ownedTenants,
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // CENTRAL: Verify OTP after signup
    // ──────────────────────────────────────────────────────────────
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string'],
            'portal' => ['required', 'in:org_admin,super_admin,tenant_user'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || $user->otp_code !== $request->otp) {
            return response()->json(['message' => 'Invalid OTP.'], 401);
        }

        if ($request->input('portal') === 'tenant_user') {
            return response()->json([
                'message' => 'Buyer, seller, and vendor accounts do not use this OTP verification flow.',
            ], 403);
        }

        if ($portalError = $this->rejectInvalidPortalAccess($request, $user, false)) {
            return $portalError;
        }

        if (Carbon::now()->greaterThan($user->otp_expires_at)) {
            return response()->json(['message' => 'OTP has expired.'], 401);
        }

        // Mark verified in central DB
        $user->email_verified_at = Carbon::now();
        $user->otp_code = null;
        $user->otp_expires_at = null;
        $user->save();

        // Also mark verified inside all tenants owned by this user
        $tenants = Tenant::where('owner_id', $user->id)->get();
        foreach ($tenants as $tenant) {
            $tenant->run(function () use ($user) {
                $tenantUser = User::where('email', $user->email)->first();
                if ($tenantUser && is_null($tenantUser->email_verified_at)) {
                    $tenantUser->email_verified_at = Carbon::now();
                    $tenantUser->save();
                }
            });
        }

        Auth::login($user);
        $request->session()->regenerate();

        $user->role = 'admin';

        return response()->json([
            'message' => 'Email verified. Login successful.',
            'user' => $user,
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // SHARED: Logout
    // ──────────────────────────────────────────────────────────────
    public function logout(Request $request)
    {
        $user = $request->user();
        $isSuperAdmin = $user && $user->is_super_admin;

        // Revoke all tokens (Sanctum)
        if ($user) {
            $user->tokens()->delete();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Logged out successfully']);
        }

        if ($isSuperAdmin) {
            return redirect()->to('/admin/login');
        }

        if (tenant()) {
            return redirect()->to('/' . tenant('id'));
        }

        return redirect()->to('/');
    }

    // ──────────────────────────────────────────────────────────────
    // SHARED: Current user
    // ──────────────────────────────────────────────────────────────
    public function me(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        // Determine role based on active role or available roles
        if ($user->is_super_admin) {
            $user->role = 'super_admin';
        } else {
            if (tenant()) {
                $availableRoles = $user->getAvailableRoles();
                $activeRole = $user->getActiveRole();
                $user->role = $activeRole;
                $user->available_roles = $availableRoles;
                $user->has_multiple_roles = $user->hasMultipleRoles();
            } else {
                $user->role = 'owner';
            }
        }

        return response()->json(['user' => $user]);
    }

    // ──────────────────────────────────────────────────────────────
    // TENANT: Select role after login (when user has multiple roles)
    // POST /api/select-role
    // ──────────────────────────────────────────────────────────────
    public function selectRole(Request $request)
    {
        $validated = $request->validate([
            'role' => ['required', 'in:vendor,seller,buyer'],
        ]);

        $user = $request->user();

        if (! tenant()) {
            return response()->json([
                'message' => 'Role selection is only available on tenant domains.',
            ], 422);
        }

        // Check if user has the requested role
        $availableRoles = $user->getAvailableRoles();
        if (! in_array($validated['role'], $availableRoles)) {
            return response()->json([
                'message' => 'User does not have the requested role.',
            ], 422);
        }

        // Store active role in session
        $user->setActiveRole($validated['role']);

        return response()->json([
            'message' => 'Role selected successfully.',
            'role' => $validated['role'],
            'redirect_url' => '/' . app(Tenancy::class)->tenant->id . '/' . $validated['role'] . '/dashboard',
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // TENANT: Switch role (navigate between dashboards)
    // POST /{tenant}/switch-role
    // ──────────────────────────────────────────────────────────────
    public function switchRole(Request $request, string $tenant)
    {
        $validated = $request->validate([
            'role' => ['required', 'in:vendor,seller,buyer'],
        ]);

        $user = $request->user() ?: auth()->guard('web')->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Check if user has the requested role
        $availableRoles = $user->getAvailableRoles();
        if (! in_array($validated['role'], $availableRoles)) {
            return response()->json([
                'message' => 'User does not have the requested role.',
            ], 422);
        }

        // Store active role in session
        $user->setActiveRole($validated['role']);

        return response()->json([
            'message' => 'Role switched successfully.',
            'role' => $validated['role'],
            'redirect_url' => '/' . $tenant . '/' . $validated['role'] . '/dashboard',
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // CENTRAL: Select organization (for owners with multiple orgs)
    // POST /api/select-organization
    // ──────────────────────────────────────────────────────────────
    public function selectTenant(Request $request)
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'string', 'exists:tenants,id'],
        ]);

        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $tenant = Tenant::where('id', $validated['tenant_id'])
            ->where('owner_id', $user->id)
            ->first();

        if (! $tenant) {
            return response()->json(['message' => 'Organization not found or access denied.'], 403);
        }

        session(['selected_tenant_id' => $tenant->id]);

        return response()->json([
            'message' => 'Organization selected successfully.',
            'redirect_url' => '/' . $tenant->id . '/org/dashboard',
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // TENANT: Check if user exists by email
    // POST /api/user/check-email
    // ──────────────────────────────────────────────────────────────
    public function checkEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        if (! tenant()) {
            $user = User::where('email', $validated['email'])->first();

            return response()->json([
                'exists' => (bool) $user,
                'name' => $user ? $user->name : null,
                'roles' => [], // Central users don't have marketplace roles here
            ]);
        }

        $user = User::where('email', $validated['email'])
            ->with(['buyerProfile', 'sellerProfile', 'vendorProfile'])
            ->first();

        if (! $user) {
            return response()->json(['exists' => false, 'roles' => []]);
        }

        $roles = [];
        if ($user->buyerProfile) {
            $roles[] = 'buyer';
        }
        if ($user->sellerProfile) {
            $roles[] = 'seller';
        }
        if ($user->vendorProfile) {
            $roles[] = 'vendor';
        }

        return response()->json([
            'exists' => true,
            'roles' => $roles,
        ]);
    }
}
