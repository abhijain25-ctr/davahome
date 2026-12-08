<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoyaltyPointLedger extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'outlet_id',
        'type',
        'points',
        'reference_type',
        'reference_id',
        'balance_after',
        'reason',
        'created_by',
    ];

    protected $casts = [
        'points' => 'float',
        'balance_after' => 'float',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
