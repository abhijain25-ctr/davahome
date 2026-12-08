<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminReturnItem extends Model
{
    protected $table = 'admin_return_items';

    protected $fillable = [
        'admin_return_id',
        'product_id',
        'batch_id',
        'batch_no',
        'expiry_date',
        'quantity',
        'purchase_rate',
        'mrp',
        'selling_price',
        'gst_rate',
        'taxable_amount',
        'gst_amount',
        'total_amount',
        'reason',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'quantity' => 'integer',
        'purchase_rate' => 'float',
        'mrp' => 'float',
        'selling_price' => 'float',
        'gst_rate' => 'float',
        'taxable_amount' => 'float',
        'gst_amount' => 'float',
        'total_amount' => 'float',
    ];

    public function adminReturn()
    {
        return $this->belongsTo(AdminReturn::class, 'admin_return_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }
}
