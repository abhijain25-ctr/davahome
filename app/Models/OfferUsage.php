<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferUsage extends Model
{
    protected $fillable = [
        'offer_id',
        'outlet_id',
        'bill_id',
        'customer_id',
        'offer_name_snapshot',
        'benefit_amount',
        'free_product_id',
        'free_quantity',
    ];

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function freeProduct()
    {
        return $this->belongsTo(Product::class, 'free_product_id');
    }
}
