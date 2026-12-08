<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionalCampaign extends Model
{
    protected $fillable = [
        'title',
        'outlet_id',
        'template_id',
        'channel',
        'estimated_recipients',
        'actual_sent',
        'status',
        'created_by',
        'scheduled_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
    ];

    public function template()
    {
        return $this->belongsTo(CommunicationTemplate::class, 'template_id');
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
