<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FranchiseLedger extends Model
{
    protected $table = 'franchise_ledgers';

    protected $fillable = [
        'outlet_id',
        'type',
        'amount',
        'balance_after',
        'reference_type',
        'reference_id',
        'reason',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'float',
        'balance_after' => 'float',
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
