<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CentralProcurementRun extends Model
{
    protected $fillable = [
        'run_number',
        'status',
        'total_skus',
        'total_shortfall_qty',
        'total_estimated_amount',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    public function items()
    {
        return $this->hasMany(CentralProcurementItem::class, 'procurement_run_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
