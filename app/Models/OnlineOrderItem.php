<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlineOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'online_order_id',
        'product_id',
        'batch_id',
        'quantity',
        'mrp',
        'unit_price',
        'tax_percent',
        'total_price',
    ];

    protected $casts = [
        'mrp' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'tax_percent' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    public function onlineOrder()
    {
        return $this->belongsTo(OnlineOrder::class);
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
