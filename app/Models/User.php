<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['employee_id', 'name', 'username', 'email', 'password', 'role', 'phone', 'date_of_joining', 'status', 'outlet_id', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Boot model and attach created observer for automatic catalog initialization.
     */
    protected static function booted(): void
    {
        static::created(function (User $user) {
            if (!app()->runningUnitTests()) {
                \App\Services\DemoCatalogService::seedForUser($user);
            }
        });
    }

    /**
     * Check if user has Admin role.
     */
    public function isAdmin(): bool
    {
        return strtolower($this->role) === 'admin';
    }

    /**
     * Check if user has Pharmacist or Store Incharge role.
     * Both operational outlet roles have full identical access to the Pharmacist Panel.
     */
    public function isPharmacist(): bool
    {
        return strtolower($this->role) === 'pharmacist' || strtolower($this->role) === 'store_incharge' || strtolower($this->role) === 'store incharge';
    }

    /**
     * Check if user has Store Incharge role.
     */
    public function isStoreIncharge(): bool
    {
        return strtolower($this->role) === 'store_incharge' || strtolower($this->role) === 'store incharge';
    }

    /**
     * Check if user has Rider role.
     */
    public function isRider(): bool
    {
        return strtolower($this->role) === 'rider';
    }

    public function riderProfile()
    {
        return $this->hasOne(Rider::class);
    }

    /**
     * Get display label for user role.
     */
    public function getRoleBadgeAttribute(): string
    {
        $r = strtolower($this->role);
        if ($r === 'admin') return 'Administrator';
        if ($r === 'store_incharge' || $r === 'store incharge') return 'Store Incharge';
        if ($r === 'rider') return 'Delivery Rider';
        return 'Pharmacist';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
