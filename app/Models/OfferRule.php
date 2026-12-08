<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferRule extends Model
{
    protected $fillable = [
        'offer_id',
        'minimum_bill_value',
        'free_product_id',
        'free_quantity',
    ];

    protected $casts = [
        'minimum_bill_value' => 'float',
        'free_quantity' => 'integer',
    ];

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }

    public function freeProduct()
    {
        return $this->belongsTo(Product::class, 'free_product_id');
    }
}
