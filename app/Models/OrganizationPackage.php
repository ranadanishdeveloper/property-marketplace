<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationPackage extends Model
{
    use HasFactory, SoftDeletes;

    protected $connection = 'central';

    protected $guarded = [];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function tenants()
    {
        return $this->hasMany(Tenant::class, 'package_id');
    }

    public function subscribers()
    {
        return $this->hasMany(User::class, 'package_id');
    }
}
