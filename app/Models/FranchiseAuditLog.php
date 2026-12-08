<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FranchiseAuditLog extends Model
{
    protected $table = 'franchise_audit_logs';

    protected $fillable = [
        'outlet_id',
        'event_type',
        'old_values',
        'new_values',
        'performed_by',
        'reason',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
