<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlineOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'customer_id',
        'outlet_id',
        'bill_id',
        'fulfillment_type',
        'status',
        'payment_status',
        'payment_mode',
        'subtotal',
        'delivery_charge',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'scheduled_date',
        'scheduled_time_slot',
        'delivery_address_snapshot',
        'notes',
        'rejection_reason',
        'confirmed_by_user_id',
        'confirmed_at',
        'cancelled_at',
    ];

    protected $casts = [
        'delivery_address_snapshot' => 'array',
        'scheduled_date' => 'date',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    const STATUS_PHARMACIST_REVIEW = 'PHARMACIST_REVIEW';
    const STATUS_ORDER_PLACED = 'ORDER_PLACED';
    const STATUS_ORDER_CONFIRMED = 'ORDER_CONFIRMED';
    const STATUS_PROCESSING = 'PROCESSING';
    const STATUS_READY_FOR_PICKUP = 'READY_FOR_PICKUP';
    const STATUS_OUT_FOR_DELIVERY = 'OUT_FOR_DELIVERY';
    const STATUS_DELIVERED = 'DELIVERED';
    const STATUS_CANCELLED = 'CANCELLED';
    const STATUS_REJECTED = 'REJECTED';

    const PAYMENT_STATUS_PENDING = 'PENDING';
    const PAYMENT_STATUS_PAID = 'PAID';
    const PAYMENT_STATUS_FAILED = 'FAILED';
    const PAYMENT_STATUS_REFUNDED = 'REFUNDED';

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function items()
    {
        return $this->hasMany(OnlineOrderItem::class);
    }

    public function prescriptionUploads()
    {
        return $this->hasMany(PrescriptionUpload::class);
    }

    public function confirmedBy()
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PHARMACIST_REVIEW => 'bg-amber-100 text-amber-800 border-amber-300',
            self::STATUS_ORDER_PLACED => 'bg-blue-100 text-blue-800 border-blue-300',
            self::STATUS_ORDER_CONFIRMED => 'bg-indigo-100 text-indigo-800 border-indigo-300',
            self::STATUS_PROCESSING => 'bg-purple-100 text-purple-800 border-purple-300',
            self::STATUS_READY_FOR_PICKUP => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::STATUS_OUT_FOR_DELIVERY => 'bg-sky-100 text-sky-800 border-sky-300 animate-pulse',
            self::STATUS_DELIVERED => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::STATUS_CANCELLED => 'bg-rose-100 text-rose-800 border-rose-300',
            self::STATUS_REJECTED => 'bg-rose-100 text-rose-800 border-rose-300',
            default => 'bg-gray-100 text-gray-800',
        };
    }
}
