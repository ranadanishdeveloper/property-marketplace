<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_name',
        'is_individual',
        'description',
        'phone',
        'address',
        'status',
    ];

    protected $casts = [
        'is_individual' => 'boolean',
        'status' => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function services()
    {
        return $this->hasMany(Service::class, 'vendor_id');
    }

    /**
     * Get the count of active services.
     */
    public function getServicesCount(): int
    {
        return $this->services()->count();
    }

    /**
     * Check if vendor can add more services based on their subscription.
     */
    public function canAddService(): bool
    {
        /** @var \App\Services\SubscriptionService $subscriptionService */
        $subscriptionService = app(\App\Services\SubscriptionService::class);

        return $subscriptionService->canCreateService($this->user, 'vendor');
    }

    /**
     * Get remaining service count for the vendor's plan.
     */
    public function getRemainingServices(): int
    {
        /** @var \App\Services\SubscriptionService $subscriptionService */
        $subscriptionService = app(\App\Services\SubscriptionService::class);

        return $subscriptionService->getRemainingLimit($this->user, 'vendor', 'services');
    }
}
