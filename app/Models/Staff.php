<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    protected $table = 'staff';

    protected $fillable = [
        'outlet_id',
        'employee_id',
        'name',
        'phone',
        'email',
        'date_of_joining',
        'role',
        'status',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
