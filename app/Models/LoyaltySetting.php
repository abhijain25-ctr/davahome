<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoyaltySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'program_name',
        'is_enabled',
        'earn_amount_per_point',
        'redemption_value_per_point',
        'min_qualifying_amount',
        'max_redemption_percent_per_bill',
        'point_expiry_days',
        'allow_cross_outlet_redemption',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'allow_cross_outlet_redemption' => 'boolean',
        'earn_amount_per_point' => 'float',
        'redemption_value_per_point' => 'float',
        'min_qualifying_amount' => 'float',
        'max_redemption_percent_per_bill' => 'float',
    ];

    public static function getActiveSettings(): self
    {
        return self::first() ?? self::create([
            'program_name' => 'DavaHome HealthRewards',
            'is_enabled' => true,
            'earn_amount_per_point' => 100.00,
            'redemption_value_per_point' => 1.00,
            'min_qualifying_amount' => 100.00,
            'max_redemption_percent_per_bill' => 50.00,
            'point_expiry_days' => 365,
            'allow_cross_outlet_redemption' => true,
        ]);
    }
}
