<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationSubscription extends Model
{
    use HasFactory;

    protected $connection = 'central';

    protected $table = 'organization_subscriptions';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'package_id',
        'stripe_customer_id',
        'stripe_subscription_id',
        'status',
        'subscription_starts_at',
        'subscription_ends_at',
        'cancelled_at',
        'payment_method',
        'currency',
    ];

    protected $casts = [
        'subscription_starts_at' => 'datetime',
        'subscription_ends_at'   => 'datetime',
        'cancelled_at'           => 'datetime',
    ];

    // ─── Relationships ───────────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(OrganizationPackage::class, 'package_id');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isExpired(): bool
    {
        return in_array($this->status, ['expired', 'cancelled']);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    // ─── Scopes ──────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['active', 'past_due']);
    }

    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Find a subscription by Stripe subscription ID.
     */
    public static function findByStripeSubscription(string $stripeSubscriptionId): ?self
    {
        return static::on('central')
            ->where('stripe_subscription_id', $stripeSubscriptionId)
            ->first();
    }

    /**
     * Find the latest active subscription for a given user.
     */
    public static function activeForUser(int $userId): ?self
    {
        return static::on('central')
            ->where('user_id', $userId)
            ->active()
            ->with('package')
            ->latest()
            ->first();
    }

    /**
     * Find the active subscription for a given tenant.
     */
    public static function activeForTenant(string $tenantId): ?self
    {
        return static::on('central')
            ->where('tenant_id', $tenantId)
            ->active()
            ->with('package')
            ->latest()
            ->first();
    }
}
