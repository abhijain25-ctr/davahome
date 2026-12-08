<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FranchiseRoyaltyRule extends Model
{
    protected $table = 'franchise_royalty_rules';

    protected $fillable = [
        'outlet_id',
        'royalty_percentage',
        'fixed_monthly_fee',
        'calculation_base',
        'effective_from',
        'effective_to',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'royalty_percentage' => 'float',
        'fixed_monthly_fee' => 'float',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
