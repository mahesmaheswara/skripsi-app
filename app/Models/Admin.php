<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admin extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
        'password'      => 'hashed',
    ];

    // -------------------------------------------------------
    // Relationships
    // -------------------------------------------------------

    public function confirmedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'confirmed_by');
    }

    public function orderLogs(): HasMany
    {
        return $this->hasMany(OrderLog::class, 'admin_id');
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    public function updateLastLogin(): void
    {
        $this->update(['last_login_at' => now()]);
    }
}