<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    protected $fillable = [
        'purchase_id', 'product_id', 'batch_no', 'mfg_date', 'expiry_date',
        'quantity', 'free_qty', 'purchase_rate', 'mrp', 'gst_rate',
        'gst_amount', 'total_amount'
    ];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
