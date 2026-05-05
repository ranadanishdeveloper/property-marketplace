<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketplacePackage extends Model
{
    use HasFactory, SoftDeletes;

    protected $connection = 'central';

    protected $table = 'marketplace_packages';

    protected $fillable = [
        'tenant_id',
        'name',
        'role',
        'price',
        'interval',
        'stripe_price_id',
        'stripe_product_id',
        'description',
        'features',
        'is_active',
        'is_free',
        'max_properties',
        'max_services',
        'max_property_purchases',
        'max_service_purchases',
    ];

    protected $casts = [
        'features' => 'array',
        'is_active' => 'boolean',
        'is_free' => 'boolean',
        'price' => 'decimal:2',
        'max_properties' => 'integer',
        'max_services' => 'integer',
        'max_property_purchases' => 'integer',
        'max_service_purchases' => 'integer',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(MarketplaceSubscription::class, 'package_id');
    }

    /**
     * Get human-readable role name.
     */
    public function getRoleLabel(): string
    {
        return match ($this->role) {
            'seller' => 'Seller',
            'vendor' => 'Vendor',
            'buyer' => 'Buyer',
            default => ucfirst($this->role),
        };
    }

    /**
     * Check if this is an unlimited plan (for properties or services).
     */
    public function hasUnlimitedProperties(): bool
    {
        return $this->max_properties === 0;
    }

    /**
     * Check if this is an unlimited plan for services.
     */
    public function hasUnlimitedServices(): bool
    {
        return $this->max_services === 0;
    }

    /**
     * Get display price (formatted).
     */
    public function getFormattedPrice(): string
    {
        if ($this->price == 0) {
            return 'FREE';
        }

        return 'AED ' . number_format($this->price, 2);
    }

    /**
     * Get interval label.
     */
    public function getIntervalLabel(): string
    {
        return 'per month';
    }

    /**
     * Scope: Get only active packages.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Get only free packages.
     */
    public function scopeFree($query)
    {
        return $query->where('is_free', true);
    }

    /**
     * Scope: Get only paid packages.
     */
    public function scopePaid($query)
    {
        return $query->where('is_free', false);
    }

    /**
     * Scope: Get packages for a specific role.
     */
    public function scopeForRole($query, string $role)
    {
        return $query->where('role', $role);
    }
}
