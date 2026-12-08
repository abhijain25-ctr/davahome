<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillItem extends Model
{
    protected $fillable = [
        'bill_id', 'product_id', 'batch_id', 'batch_no', 'expiry_date',
        'quantity', 'mrp', 'unit_price', 'discount_amount',
        'gst_rate', 'gst_amount', 'total_amount'
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function returnItems()
    {
        return $this->hasMany(BillReturnItem::class, 'bill_item_id');
    }

    public function returnedQuantity(): int
    {
        return (int) $this->returnItems()->sum('quantity');
    }
}
