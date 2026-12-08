<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutletCashTransaction extends Model
{
    protected $fillable = [
        'outlet_id',
        'transaction_type',
        'reference_no',
        'expense_type',
        'amount',
        'cash_in',
        'cash_out',
        'upi_amount',
        'card_amount',
        'transaction_date',
        'status',
        'description',
        'receipt_path',
        'receipt_original_name',
        'submitted_by',
        'submitted_employee_name',
        'submitted_employee_code',
        'submitted_at',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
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

    /**
     * Submitter Employee Name Accessor (Audit Snapshot or Relation Fallback).
     */
    public function getSubmitterNameAttribute(): string
    {
        if (!empty($this->submitted_employee_name)) {
            return $this->submitted_employee_name;
        }
        if ($this->submitter) {
            return $this->submitter->name;
        }
        return 'System';
    }

    /**
     * Submitter Employee Code Accessor (Audit Snapshot or Relation Fallback).
     */
    public function getSubmitterCodeAttribute(): string
    {
        if (!empty($this->submitted_employee_code)) {
            return $this->submitted_employee_code;
        }
        if ($this->submitter && !empty($this->submitter->employee_id)) {
            return $this->submitter->employee_id;
        }
        return 'EMP-' . str_pad($this->submitted_by ?: 1, 4, '0', STR_PAD_LEFT);
    }
}
