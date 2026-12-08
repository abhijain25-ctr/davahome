<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchPriceHistory extends Model
{
    protected $table = 'batch_price_histories';

    protected $fillable = [
        'batch_id', 'product_id', 'batch_no', 'mrp',
        'old_discount_pct', 'old_discount_amount', 'old_d_price',
        'new_discount_pct', 'new_discount_amount', 'new_d_price',
        'reason', 'created_by', 'created_by_name'
    ];

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
