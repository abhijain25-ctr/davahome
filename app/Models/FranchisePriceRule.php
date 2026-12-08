<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FranchisePriceRule extends Model
{
    protected $table = 'franchise_price_rules';

    protected $fillable = [
        'outlet_id',
        'product_id',
        'price_type',
        'override_value',
        'effective_from',
        'effective_to',
        'is_active',
        'approved_by',
    ];

    protected $casts = [
        'override_value' => 'float',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isEffectiveOn(?string $date = null): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $checkDate = $date ? \Carbon\Carbon::parse($date)->toDateString() : now()->toDateString();
        $from = $this->effective_from ? $this->effective_from->toDateString() : null;
        $to = $this->effective_to ? $this->effective_to->toDateString() : null;

        if ($from && $checkDate < $from) {
            return false;
        }

        if ($to && $checkDate > $to) {
            return false;
        }

        return true;
    }
}
