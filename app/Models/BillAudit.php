<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillAudit extends Model
{
    use HasFactory;

    protected $fillable = [
        'bill_id',
        'bill_no',
        'user_id',
        'user_name',
        'original_data',
        'new_data',
        'reason',
    ];

    protected $casts = [
        'original_data' => 'array',
        'new_data' => 'array',
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
