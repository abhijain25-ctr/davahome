<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutletDailyClosing extends Model
{
    protected $fillable = [
        'outlet_id',
        'closing_date',
        'expected_cash',
        'physical_cash',
        'variance_amount',
        'reason',
        'submitted_by',
        'status',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
