<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminReturn extends Model
{
    protected $table = 'admin_returns';

    protected $fillable = [
        'return_no',
        'return_type',
        'outlet_id',
        'supplier_id',
        'purchase_id',
        'return_date',
        'reason',
        'notes',
        'subtotal_amount',
        'taxable_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'tax_amount',
        'total_amount',
        'expected_credit',
        'status',
        'submitted_by',
        'employee_name',
        'employee_code',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
    ];

    protected $casts = [
        'return_date' => 'date',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'subtotal_amount' => 'float',
        'taxable_amount' => 'float',
        'cgst_amount' => 'float',
        'sgst_amount' => 'float',
        'igst_amount' => 'float',
        'tax_amount' => 'float',
        'total_amount' => 'float',
        'expected_credit' => 'float',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function items()
    {
        return $this->hasMany(AdminReturnItem::class, 'admin_return_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
