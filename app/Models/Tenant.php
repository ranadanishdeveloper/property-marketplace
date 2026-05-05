<?php

namespace App\Models;

use App\Models\OrganizationBillingHistory;
use App\Models\OrganizationSubscription;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $fillable = ['id', 'name', 'owner_id', 'status'];

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'owner_id',
            'status',
        ];
    }

    protected $casts = [
        'status' => 'string',
    ];

    public function toggleStatus(): string
    {
        $this->status = $this->status === 'active' ? 'suspended' : 'active';
        $this->save();
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * All subscription records for this organization.
     */
    public function subscriptions()
    {
        return $this->hasMany(OrganizationSubscription::class, 'tenant_id', 'id');
    }

    /**
     * The latest active subscription for this organization.
     */
    public function activeSubscription()
    {
        return $this->hasOne(OrganizationSubscription::class, 'tenant_id', 'id')
            ->whereIn('status', ['active', 'past_due'])
            ->latest();
    }

    /**
     * Resolve the package through the active subscription.
     */
    public function getPackageAttribute()
    {
        if ($this->relationLoaded('activeSubscription')) {
            return $this->activeSubscription->package ?? null;
        }

        $sub = $this->subscriptions()
            ->whereIn('status', ['active', 'past_due'])
            ->with('package')
            ->latest()
            ->first();

        return $sub ? $sub->package : null;
    }

    /**
     * Resolve subscription_ends_at through the active subscription.
     */
    public function getSubscriptionEndsAtAttribute()
    {
        if ($this->relationLoaded('activeSubscription')) {
            return $this->activeSubscription->subscription_ends_at ?? null;
        }

        $sub = $this->subscriptions()
            ->whereIn('status', ['active', 'past_due'])
            ->latest()
            ->first();

        return $sub ? $sub->subscription_ends_at : null;
    }

    public function billingHistories()
    {
        return $this->hasMany(OrganizationBillingHistory::class, 'organization_id', 'id');
    }
}
