<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    protected $fillable = [
        'name',
        'description',
        'offer_type',
        'status',
        'minimum_bill_value',
        'maximum_discount',
        'discount_percent',
        'discount_amount',
        'apply_on',
        'buy_quantity',
        'buy_product_id',
        'free_product_id',
        'free_quantity',
        'allow_stacking',
        'start_at',
        'end_at',
        'outlet_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'allow_stacking' => 'boolean',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function outlets()
    {
        return $this->belongsToMany(Outlet::class, 'offer_outlets');
    }

    public function rules()
    {
        return $this->hasMany(OfferRule::class)->orderBy('minimum_bill_value', 'asc');
    }

    public function buyProduct()
    {
        return $this->belongsTo(Product::class, 'buy_product_id');
    }

    public function freeProduct()
    {
        return $this->belongsTo(Product::class, 'free_product_id');
    }

    public function usages()
    {
        return $this->hasMany(OfferUsage::class);
    }

    /**
     * Determine computed status based on validity dates.
     */
    public function getComputedStatusAttribute(): string
    {
        if ($this->status === 'PAUSED' || $this->status === 'CANCELLED' || $this->status === 'DRAFT') {
            return $this->status;
        }

        $now = Carbon::now('Asia/Kolkata');
        if ($now->lt($this->start_at)) {
            return 'SCHEDULED';
        }
        if ($now->gt($this->end_at)) {
            return 'EXPIRED';
        }

        return 'ACTIVE';
    }
}
