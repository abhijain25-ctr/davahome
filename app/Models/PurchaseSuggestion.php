<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseSuggestion extends Model
{
    use HasFactory;

    protected $table = 'purchase_suggestions';

    protected $fillable = [
        'suggestion_number',
        'product_id',
        'supplier_id',
        'outlet_id',
        'sku',
        'current_stock',
        'reserved_stock',
        'available_stock',
        'min_stock_level',
        'reorder_level',
        'target_stock_level',
        'suggested_qty',
        'status',
        'priority',
        'outlet_demand_breakdown',
        'dismissed_by',
        'dismissed_at',
        'dismiss_reason',
        'purchase_id',
        'procurement_run_id',
        'generated_by_type',
        'created_by',
    ];

    protected $casts = [
        'current_stock' => 'integer',
        'reserved_stock' => 'integer',
        'available_stock' => 'integer',
        'min_stock_level' => 'integer',
        'reorder_level' => 'integer',
        'target_stock_level' => 'integer',
        'suggested_qty' => 'integer',
        'outlet_demand_breakdown' => 'array',
        'dismissed_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function dismisser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dismissed_by');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    public function procurementRun(): BelongsTo
    {
        return $this->belongsTo(CentralProcurementRun::class, 'procurement_run_id');
    }
}
