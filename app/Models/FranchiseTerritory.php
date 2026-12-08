<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FranchiseTerritory extends Model
{
    protected $table = 'franchise_territories';

    protected $fillable = [
        'name',
        'code',
        'pincode_start',
        'pincode_end',
        'assigned_outlet_id',
        'status',
    ];

    public function assignedOutlet()
    {
        return $this->belongsTo(Outlet::class, 'assigned_outlet_id');
    }
}
