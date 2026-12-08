<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerWebProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'mobile',
        'password_hash',
        'otp_code',
        'otp_expires_at',
        'is_active',
    ];

    protected $casts = [
        'otp_expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
