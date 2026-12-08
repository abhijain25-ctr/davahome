<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrescriptionUpload extends Model
{
    use HasFactory;

    protected $fillable = [
        'online_order_id',
        'customer_id',
        'file_path',
        'verification_status',
        'verified_by_user_id',
        'pharmacist_notes',
    ];

    public function onlineOrder()
    {
        return $this->belongsTo(OnlineOrder::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
