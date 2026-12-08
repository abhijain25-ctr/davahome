<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'outlet_id',
        'bill_id',
        'customer_id',
        'fulfillment_type',
        'scheduled_date',
        'scheduled_time_slot',
        'delivery_address_id',
        'delivery_address_snapshot',
        'rider_id',
        'status',
        'payment_status',
        'payment_mode',
        'total_amount',
        'delivery_charge',
        'cod_amount_collected',
        'cod_collected_at',
        'cod_collected_by_rider_id',
        'failure_reason',
        'notes',
        'created_by_user_id',
        'assigned_at',
        'dispatched_at',
        'delivered_at',
        'pickup_completed_at',
        'failed_at',
        'provider',
        'provider_order_id',
        'provider_tracking_id',
        'provider_tracking_url',
        'provider_status',
    ];

    protected $casts = [
        'delivery_address_snapshot' => 'array',
        'scheduled_date' => 'date',
        'total_amount' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'cod_amount_collected' => 'decimal:2',
        'cod_collected_at' => 'datetime',
        'assigned_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'delivered_at' => 'datetime',
        'pickup_completed_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    const FULFILLMENT_PICKUP = 'PICKUP';
    const FULFILLMENT_HOME_DELIVERY = 'HOME_DELIVERY';
    const FULFILLMENT_SCHEDULED = 'SCHEDULED';

    const STATUS_PENDING = 'PENDING';
    const STATUS_CONFIRMED = 'CONFIRMED';
    const STATUS_READY_FOR_PICKUP = 'READY_FOR_PICKUP';
    const STATUS_SCHEDULED = 'SCHEDULED';
    const STATUS_READY_FOR_DISPATCH = 'READY_FOR_DISPATCH';
    const STATUS_ASSIGNED = 'ASSIGNED';
    const STATUS_OUT_FOR_DELIVERY = 'OUT_FOR_DELIVERY';
    const STATUS_DELIVERED = 'DELIVERED';
    const STATUS_FAILED = 'FAILED';
    const STATUS_CANCELLED = 'CANCELLED';
    const STATUS_RETURNED = 'RETURNED';

    const PAYMENT_STATUS_PENDING = 'PENDING';
    const PAYMENT_STATUS_COD = 'COD';
    const PAYMENT_STATUS_PAID = 'PAID';
    const PAYMENT_STATUS_CREDIT = 'CREDIT';

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function deliveryAddress()
    {
        return $this->belongsTo(DeliveryAddress::class);
    }

    public function rider()
    {
        return $this->belongsTo(Rider::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function codCollectedByRider()
    {
        return $this->belongsTo(Rider::class, 'cod_collected_by_rider_id');
    }

    public function assignments()
    {
        return $this->hasMany(RiderAssignment::class);
    }

    public function activeAssignment()
    {
        return $this->hasOne(RiderAssignment::class)->where('is_active', true);
    }

    public function statusHistories()
    {
        return $this->hasMany(DeliveryStatusHistory::class)->orderBy('created_at', 'asc');
    }

    public function getFormattedAddressAttribute(): string
    {
        $snap = $this->delivery_address_snapshot ?? [];
        if (empty($snap)) {
            return 'N/A';
        }

        $parts = array_filter([
            $snap['recipient_name'] ?? null,
            !empty($snap['phone']) ? 'Ph: ' . $snap['phone'] : null,
            $snap['address_line'] ?? null,
            $snap['area_locality'] ?? null,
            isset($snap['city']) ? $snap['city'] . (!empty($snap['state']) ? ', ' . $snap['state'] : '') . (!empty($snap['pincode']) ? ' - ' . $snap['pincode'] : '') : null,
            !empty($snap['landmark']) ? 'Landmark: ' . $snap['landmark'] : null,
        ]);

        return implode(', ', $parts);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'bg-amber-100 text-amber-800 border-amber-300',
            self::STATUS_CONFIRMED => 'bg-blue-100 text-blue-800 border-blue-300',
            self::STATUS_READY_FOR_PICKUP => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::STATUS_SCHEDULED => 'bg-purple-100 text-purple-800 border-purple-300',
            self::STATUS_READY_FOR_DISPATCH => 'bg-indigo-100 text-indigo-800 border-indigo-300',
            self::STATUS_ASSIGNED => 'bg-purple-100 text-purple-800 border-purple-300',
            self::STATUS_OUT_FOR_DELIVERY => 'bg-sky-100 text-sky-800 border-sky-300 animate-pulse',
            self::STATUS_DELIVERED => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::STATUS_FAILED => 'bg-rose-100 text-rose-800 border-rose-300',
            self::STATUS_CANCELLED => 'bg-gray-100 text-gray-800 border-gray-300',
            self::STATUS_RETURNED => 'bg-orange-100 text-orange-800 border-orange-300',
            default => 'bg-gray-100 text-gray-800',
        };
    }

    public function getFulfillmentBadgeAttribute(): string
    {
        return match ($this->fulfillment_type) {
            self::FULFILLMENT_PICKUP => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::FULFILLMENT_SCHEDULED => 'bg-purple-100 text-purple-800 border-purple-300',
            self::FULFILLMENT_HOME_DELIVERY => 'bg-blue-100 text-blue-800 border-blue-300',
            default => 'bg-gray-100 text-gray-800',
        };
    }
}
