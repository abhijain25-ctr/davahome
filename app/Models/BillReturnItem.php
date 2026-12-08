<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillReturnItem extends Model
{
    protected $table = 'bill_return_items';

    protected $fillable = [
        'bill_return_id',
        'bill_id',
        'bill_item_id',
        'product_id',
        'batch_id',
        'batch_no',
        'expiry_date',
        'quantity',
        'unit_price',
        'gst_rate',
        'gst_amount',
        'total_amount',
    ];

    public function billReturn()
    {
        return $this->belongsTo(BillReturn::class, 'bill_return_id');
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function billItem()
    {
        return $this->belongsTo(BillItem::class);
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
