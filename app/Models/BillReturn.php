<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillReturn extends Model
{
    protected $table = 'bill_returns';

    protected $fillable = [
        'return_no',
        'bill_id',
        'bill_no',
        'return_date',
        'refund_amount',
        'payment_mode',
        'reason',
        'created_by',
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function items()
    {
        return $this->hasMany(BillReturnItem::class, 'bill_return_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
