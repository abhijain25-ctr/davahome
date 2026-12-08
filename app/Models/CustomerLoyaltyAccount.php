<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerLoyaltyAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'tier_id',
        'total_spend',
        'total_points_earned',
        'total_points_redeemed',
        'current_balance',
        'last_activity_at',
    ];

    protected $casts = [
        'total_spend' => 'float',
        'total_points_earned' => 'float',
        'total_points_redeemed' => 'float',
        'current_balance' => 'float',
        'last_activity_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function tier()
    {
        return $this->belongsTo(MembershipTier::class, 'tier_id');
    }

    public function ledgers()
    {
        return $this->hasMany(LoyaltyPointLedger::class, 'customer_id', 'customer_id');
    }
}
