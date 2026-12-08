<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MembershipTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'min_spend',
        'earn_multiplier',
        'bonus_points_on_tier_up',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'min_spend' => 'float',
        'earn_multiplier' => 'float',
        'bonus_points_on_tier_up' => 'float',
        'is_active' => 'boolean',
    ];

    public function accounts()
    {
        return $this->hasMany(CustomerLoyaltyAccount::class, 'tier_id');
    }

    public static function getTierForTotalSpend(float $spend): ?self
    {
        return self::where('is_active', true)
            ->where('min_spend', '<=', $spend)
            ->orderBy('min_spend', 'desc')
            ->first();
    }
}
