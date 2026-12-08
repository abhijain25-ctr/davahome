<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    protected $fillable = [
        'name', 'qualification', 'registration_no', 'hospital_name',
        'phone', 'email', 'address', 'status', 'created_by', 'updated_by'
    ];

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
