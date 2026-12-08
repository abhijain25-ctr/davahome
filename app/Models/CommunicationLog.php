<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationLog extends Model
{
    protected $fillable = [
        'idempotency_key',
        'customer_id',
        'outlet_id',
        'message_type',
        'category',
        'channel',
        'template_code',
        'provider_name',
        'provider_message_id',
        'destination_phone',
        'destination_phone_masked',
        'message_body',
        'status',
        'attempt_count',
        'queued_at',
        'sent_at',
        'delivered_at',
        'failed_at',
        'failure_reason',
        'related_bill_id',
        'related_reminder_id',
        'related_transfer_id',
        'parent_log_id',
        'created_by',
    ];

    protected $casts = [
        'queued_at' => 'datetime',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function parentLog()
    {
        return $this->belongsTo(CommunicationLog::class, 'parent_log_id');
    }
}
