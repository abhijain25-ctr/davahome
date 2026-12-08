<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $fillable = [
        'purchase_no', 'invoice_no', 'invoice_date', 'supplier_id',
        'pre_tax_amount', 'total_amount', 'discount_percent', 'discount_amount',
        'taxable_amount', 'cgst_amount', 'sgst_amount', 'igst_amount', 'gst_amount',
        'net_amount', 'payment_status', 'status', 'receiving_location', 'created_by',
        'updated_by', 'posted_by', 'posted_at'
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
