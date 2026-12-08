<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerCommunicationPreference extends Model
{
    protected $fillable = [
        'customer_id',
        'whatsapp_enabled',
        'sms_enabled',
        'promotional_enabled',
        'preferred_language',
        'opted_out_at',
    ];

    protected $casts = [
        'whatsapp_enabled' => 'boolean',
        'sms_enabled' => 'boolean',
        'promotional_enabled' => 'boolean',
        'opted_out_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
