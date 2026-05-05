<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketplaceSubscription extends Model
{
    use HasFactory;

    protected $connection = 'central';

    protected $fillable = [
        'user_id',
        'tenant_id',
        'package_id',
        'stripe_customer_id',
        'role',
        'stripe_subscription_id',
        'status',
        'auto_renew',
        'starts_at',
        'ends_at',
        'grace_period_ends_at',
        'cancelled_at',
        'payment_method',
        'currency',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'grace_period_ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'auto_renew' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function package()
    {
        return $this->belongsTo(MarketplacePackage::class);
    }

    /**
     * Check if subscription is currently active (not expired and status is active/past_due).
     */
    public function isActive(): bool
    {
        $isExpired = $this->ends_at && $this->ends_at->isPast();
        $isActiveStatus = in_array($this->status, ['active', 'past_due']);

        return !$isExpired && $isActiveStatus;
    }

    public function isOnGracePeriod(): bool
    {
        return $this->status === 'past_due'
            && $this->grace_period_ends_at
            && $this->grace_period_ends_at->isFuture();
    }

    /**
     * Check if subscription has expired.
     */
    public function hasExpired(): bool
    {
        return $this->ends_at && $this->ends_at->isPast();
    }

    /**
     * Get days remaining until expiry.
     */
    public function getDaysRemaining(): ?int
    {
        if (!$this->ends_at) {
            return null;
        }

        $days = $this->ends_at->diffInDays(now());

        return $days >= 0 ? $days : null;
    }

    /**
     * Check if subscription is expiring soon (within 7 days).
     */
    public function isExpiringSoon(): bool
    {
        $daysRemaining = $this->getDaysRemaining();

        return $daysRemaining !== null && $daysRemaining <= 7;
    }

    /**
     * Find a marketplace subscription by Stripe subscription ID.
     */
    public static function findByStripeSubscription(string $stripeSubscriptionId): ?self
    {
        return static::on('central')
            ->where('stripe_subscription_id', $stripeSubscriptionId)
            ->first();
    }

    /**
     * Get subscription status label for display.
     */
    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'active' => 'Active',
            'past_due' => 'Past Due',
            'expired' => 'Expired',
            'cancelled' => 'Cancelled',
            'pending' => 'Pending',
            default => ucfirst($this->status),
        };
    }

    /**
     * Scope: Get only active subscriptions.
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['active', 'past_due'])
            ->where(function ($q) {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            });
    }

    /**
     * Scope: Get only expired subscriptions.
     */
    public function scopeExpired($query)
    {
        return $query->where('ends_at', '<=', now())
            ->whereIn('status', ['active', 'past_due', 'expired']);
    }

    /**
     * Scope: Get subscriptions for a specific user and role.
     */
    public function scopeForUserRole($query, int $userId, string $role)
    {
        return $query->where('user_id', $userId)->where('role', $role);
    }

    /**
     * Scope: Get subscriptions for a specific tenant.
     */
    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeForRole($query, string $role)
    {
        return $query->where('role', $role);
    }
}
