<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationBillingHistory extends Model
{
    use HasFactory;

    protected $table = 'organization_billing_histories';

    protected $fillable = [
        'organization_id',
        'user_id',
        'package_id',
        'stripe_payment_intent_id',
        'transaction_id',
        'amount',
        'currency',
        'status',
        'billing_start_date',
        'billing_end_date',
        'payment_method',
        'invoice_number',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'billing_start_date' => 'date',
        'billing_end_date' => 'date',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'organization_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(OrganizationPackage::class, 'package_id');
    }

    public function scopeForOrganization($query, string $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }

    public function scopeSuccessful($query)
    {
        return $query->where('status', 'success');
    }

    public static function generateInvoiceNumber(): string
    {
        $year = date('Y');
        $month = date('m');
        $count = self::whereYear('created_at', date('Y'))->count() + 1;

        return sprintf('INV-%s-%04d', $year, $count);
    }
}
