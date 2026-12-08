<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'name', 'company_name', 'gstin', 'dl_number', 'phone', 'email',
        'address', 'city', 'state', 'pincode', 'opening_balance', 'status',
        'created_by', 'updated_by'
    ];

    public function getGstNumberAttribute()
    {
        return $this->gstin;
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }
}
