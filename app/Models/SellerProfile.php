<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SellerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_name',
        'description',
        'phone',
        'address',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function properties()
    {
        return $this->hasMany(Property::class, 'seller_id');
    }

    /**
     * Get the count of active properties.
     */
    public function getPropertiesCount(): int
    {
        return $this->properties()->count();
    }

    /**
     * Check if seller can add more properties based on their subscription.
     */
    public function canAddProperty(): bool
    {
        /** @var \App\Services\SubscriptionService $subscriptionService */
        $subscriptionService = app(\App\Services\SubscriptionService::class);

        return $subscriptionService->canCreateProperty($this->user, 'seller');
    }

    /**
     * Get remaining property count for the seller's plan.
     */
    public function getRemainingProperties(): int
    {
        /** @var \App\Services\SubscriptionService $subscriptionService */
        $subscriptionService = app(\App\Services\SubscriptionService::class);

        return $subscriptionService->getRemainingLimit($this->user, 'seller', 'properties');
    }
}
