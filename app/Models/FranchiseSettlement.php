<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FranchiseSettlement extends Model
{
    protected $table = 'franchise_settlements';

    protected $fillable = [
        'outlet_id',
        'period_name',
        'period_start',
        'period_end',
        'gross_sales',
        'returns_amount',
        'eligible_sales_base',
        'royalty_rate_applied',
        'royalty_amount_calculated',
        'adjustments_amount',
        'total_payable',
        'paid_amount',
        'outstanding_amount',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'gross_sales' => 'float',
        'returns_amount' => 'float',
        'eligible_sales_base' => 'float',
        'royalty_rate_applied' => 'float',
        'royalty_amount_calculated' => 'float',
        'adjustments_amount' => 'float',
        'total_payable' => 'float',
        'paid_amount' => 'float',
        'outstanding_amount' => 'float',
        'approved_at' => 'datetime',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function ledgers()
    {
        return $this->hasMany(FranchiseLedger::class, 'reference_id')
                    ->where('reference_type', 'FranchiseSettlement');
    }
}
