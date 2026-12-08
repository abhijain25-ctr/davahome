<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CentralProcurementItem extends Model
{
    protected $fillable = [
        'procurement_run_id',
        'product_id',
        'supplier_id',
        'product_name',
        'total_demand_qty',
        'central_stock_allocated_qty',
        'shortfall_qty',
        'proposed_qty',
        'received_qty',
        'unit_price',
        'ptr',
        'mrp',
        'total_amount',
        'status',
        'outlet_demand_breakdown',
        'override_reason',
        'purchase_id',
    ];

    protected $casts = [
        'outlet_demand_breakdown' => 'array',
    ];

    public function procurementRun()
    {
        return $this->belongsTo(CentralProcurementRun::class, 'procurement_run_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }
}
