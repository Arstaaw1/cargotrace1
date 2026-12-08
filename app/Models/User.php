<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    // ─── Role Constants ───────────────────────────────────────────────────────
    const ROLE_ADMIN    = 'admin';
    const ROLE_OPERATOR = 'operator';
    const ROLE_CUSTOMER = 'customer';

    const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_OPERATOR,
        self::ROLE_CUSTOMER,
    ];

    // ─── Mass Assignable ──────────────────────────────────────────────────────
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'company',
        'is_active',
    ];

    // ─── Hidden Fields ────────────────────────────────────────────────────────
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // ─── Casts ────────────────────────────────────────────────────────────────
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // ─── Role Helpers ─────────────────────────────────────────────────────────
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isOperator(): bool
    {
        return $this->role === self::ROLE_OPERATOR;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    /**
     * Check if user has any of the given roles.
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles);
    }

    // ─── Accessors ────────────────────────────────────────────────────────────
    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN    => __('System Administrator'),
            self::ROLE_OPERATOR => __('Logistics Operator'),
            self::ROLE_CUSTOMER => __('Customer'),
            default             => __('Unknown'),
        };
    }

    public function getRoleBadgeColorAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN    => 'red',
            self::ROLE_OPERATOR => 'blue',
            self::ROLE_CUSTOMER => 'green',
            default             => 'gray',
        };
    }

    public function getInitialsAttribute(): string
    {
        $words = explode(' ', trim($this->name));
        if (count($words) >= 2) {
            return strtoupper($words[0][0] . $words[1][0]);
        }
        return strtoupper(substr($this->name, 0, 2));
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'user_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function unreadNotifications()
    {
        return $this->hasMany(Notification::class)->where('is_read', false);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
