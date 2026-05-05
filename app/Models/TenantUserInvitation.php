<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TenantUserInvitation extends Model
{
    protected $table = 'tenant_user_invitations';

    public $timestamps = true;

    protected $fillable = [
        'email',
        'role',
        'token',
        'invited_by',
        'status',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function inviter()
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public static function createForEmail(string $email, string $role, int $invitedBy): self
    {
        return self::create([
            'email' => $email,
            'role' => $role,
            'token' => Str::random(64),
            'invited_by' => $invitedBy,
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);
    }

    public function isValid(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture();
    }
}
