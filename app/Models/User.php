<?php

namespace App\Models;

use Laravel\Sanctum\NewAccessToken;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
// Subscription lookups – resolved at runtime from the central DB
// (no circular import issue; OrganizationSubscription lives in same namespace)

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;


    protected $fillable = [
        'name',
        'email',
        'password',
        'is_super_admin',
        'status',
        'otp_code',
        'otp_expires_at',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
        'otp_expires_at',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'password' => 'hashed',
        'is_super_admin' => 'boolean',
        'status' => 'string',
    ];

    public function toggleStatus(): string
    {
        $this->status = $this->status === 'active' ? 'inactive' : 'active';
        $this->save();
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    public function hasRole(string $roleSlug): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        $roleSlug = strtolower($roleSlug);

        if ($roleSlug === 'owner' || $roleSlug === 'super_admin') {
            return $this->is_super_admin === true;
        }

        if (tenant()) {
            // If we are in tenant context, we should ensure we are querying the tenant database.
            // If this user model instance is bound to 'central', we need to be careful.
            $role = \DB::connection()->table('roles')->where('slug', $roleSlug)->first();
            if ($role) {
                return \DB::connection()->table('user_roles')
                    ->where('user_id', $this->id)
                    ->where('role_id', $role->id)
                    ->exists();
            }

            return false;
        }

        return $this->roles()->where('slug', $roleSlug)->exists();
    }

    /**
     * Get all available roles for the user in tenant context
     * Returns array of role slugs: ['vendor', 'seller'], ['seller'], etc.
     */
    public function getAvailableRoles(): array
    {
        if (! tenant()) {
            return [];
        }

        if ($this->is_super_admin) {
            return ['owner'];
        }

        return $this->roles()->pluck('slug')->toArray();
    }

    /**
     * Check if user has multiple marketplace roles
     */
    public function hasMultipleRoles(): bool
    {
        if (! tenant()) {
            return false;
        }

        return $this->roles()->count() > 1;
    }

    /**
     * Get currently active role (stored in session or defaults to first available)
     */
    public function getActiveRole(): string
    {
        $activeRole = session('user_active_role');
        if ($activeRole && $this->hasRole($activeRole)) {
            return $activeRole;
        }

        if ($this->is_super_admin && tenant()) {
            return 'owner';
        }

        $roles = $this->getAvailableRoles();

        return $roles[0] ?? 'buyer';
    }

    /**
     * Set the active role for this session
     */
    public function setActiveRole(string $roleSlug): void
    {
        if ($this->hasRole($roleSlug)) {
            session(['user_active_role' => strtolower($roleSlug)]);
        }
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        $permissionSlug = strtolower($permissionSlug);

        if (tenant()) {
            if ($this->is_super_admin) {
                return true;
            }

            $permission = Permission::where('slug', $permissionSlug)->first();
            if ($permission) {
                foreach ($this->roles as $role) {
                    if ($role->hasPermission($permissionSlug)) {
                        return true;
                    }
                }
            }

            return false;
        }

        foreach ($this->roles as $role) {
            if ($role->hasPermission($permissionSlug)) {
                return true;
            }
        }

        return false;
    }

    public function vendorProfile()
    {
        return $this->hasOne(VendorProfile::class);
    }

    public function sellerProfile()
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function buyerProfile()
    {
        return $this->hasOne(BuyerProfile::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function ownedTenants()
    {
        return $this->hasMany(Tenant::class, 'owner_id');
    }

    /**
     * All subscription records belonging to this user (across all orgs).
     */
    public function subscriptions()
    {
        return $this->hasMany(OrganizationSubscription::class, 'user_id');
    }

    /**
     * The most recent active subscription for this user.
     */
    public function activeSubscription()
    {
        return $this->hasOne(OrganizationSubscription::class, 'user_id')
            ->whereIn('status', ['active', 'past_due'])
            ->latest();
    }

    /**
     * Get marketplace subscriptions for this user
     */
    public function marketplaceSubscriptions()
    {
        return $this->hasMany(MarketplaceSubscription::class);
    }

    /**
     * Get active marketplace subscription for a specific tenant and role
     */
    public function activeMarketplaceSubscription(string $tenantId, string $role)
    {
        return $this->marketplaceSubscriptions()
            ->where('tenant_id', $tenantId)
            ->where('role', $role)
            ->active()
            ->latest()
            ->first();
    }

    /**
     * Create an API token from the central user record so central /api routes
     * can authenticate requests that originate from tenant-scoped pages.
     */
    public function createCentralAccessToken(string $name, array $abilities = ['*']): NewAccessToken
    {
        return $this->resolveCentralUser()->createToken($name, $abilities);
    }

    /**
     * Resolve the matching central user record for the current authenticated user.
     */
    public function resolveCentralUser(): self
    {
        return static::on('central')->find($this->getKey())
            ?? static::on('central')->where('email', $this->email)->first()
            ?? $this;
    }

    /**
     * Resolve the current package via the active subscription.
     * Falls back to the Free Plan if none exists.
     */
    public function getCurrentPackageAttribute()
    {
        $centralUserId = $this->resolveCentralUser()->id;

        $subscription = OrganizationSubscription::on('central')
            ->where('user_id', $centralUserId)
            ->whereIn('status', ['active', 'past_due'])
            ->with('package')
            ->latest()
            ->first();

        if ($subscription && $subscription->package) {
            return $subscription->package;
        }

        // Fallback: free plan
        $free = OrganizationPackage::on('central')->where('price', 0)->first();
        if (! $free) {
            $free = OrganizationPackage::on('central')->create([
                'name'              => 'Free Plan',
                'price'             => 0,
                'max_organizations' => 1,
                'features'          => 'One Organization, Standard Dashboard',
            ]);
        }

        return $free;
    }

    public function getMaxOrganizationsAttribute(): int
    {
        $package = $this->currentPackage;

        return $package ? (int) $package->max_organizations : 1;
    }

    public function getRoleAttribute()
    {
        if (! empty($this->attributes['role'])) {
            return $this->attributes['role'];
        }

        if ($this->is_super_admin) {
            return tenant() ? 'owner' : 'super_admin';
        }

        if (tenant()) {
            $role = $this->roles()->first();

            return $role ? $role->slug : 'buyer';
        }

        return null;
    }

    public function getTenantRoleAttribute(): ?string
    {
        if (! empty($this->attributes['tenant_role'])) {
            return $this->attributes['tenant_role'];
        }

        if ($this->is_super_admin) {
            return 'owner';
        }

        if (tenant()) {
            $role = $this->roles()->first();

            return $role ? $role->slug : 'buyer';
        }

        return null;
    }
}
