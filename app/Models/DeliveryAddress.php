<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryAddress extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'recipient_name',
        'phone',
        'address_line',
        'area_locality',
        'city',
        'state',
        'pincode',
        'landmark',
        'label',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function getFormattedAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address_line,
            $this->area_locality,
            $this->city,
            ($this->state ?: 'State') . ' - ' . $this->pincode,
            $this->landmark ? 'Landmark: ' . $this->landmark : null,
        ]);

        return implode(', ', $parts);
    }
}
