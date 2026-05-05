<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    use HasFactory;

    protected $appends = [
        'primary_image_url',
    ];

    protected $fillable = [
        'seller_id',
        'title',
        'description',
        'price',
        'location',
        'bedrooms',
        'bathrooms',
        'area',
        'property_type',
        'status',
    ];

    public function seller()
    {
        return $this->belongsTo(SellerProfile::class, 'seller_id');
    }

    public function images()
    {
        return $this->hasMany(PropertyImage::class)
            ->orderByDesc('is_primary')
            ->orderBy('id');
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        $primaryImage = $this->relationLoaded('images')
            ? $this->images->first()
            : $this->images()->first();

        return $primaryImage?->image_url;
    }
}
