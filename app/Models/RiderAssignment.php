<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiderAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'delivery_order_id',
        'rider_id',
        'assigned_by_user_id',
        'assigned_at',
        'previous_rider_id',
        'reassignment_reason',
        'is_active',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function deliveryOrder()
    {
        return $this->belongsTo(DeliveryOrder::class);
    }

    public function rider()
    {
        return $this->belongsTo(Rider::class);
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    public function previousRider()
    {
        return $this->belongsTo(Rider::class, 'previous_rider_id');
    }
}
