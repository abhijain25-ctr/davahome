<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShortbookHistory extends Model
{
    protected $fillable = [
        'product_id',
        'entered_at',
        'stock_at_entry',
        'threshold',
        'fulfilled_at',
        'stock_after_fulfillment',
        'restock_quantity',
        'status',
        'source',
        'created_by',
    ];

    protected $casts = [
        'entered_at' => 'datetime',
        'fulfilled_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
