<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashbookEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'entry_date',
        'type',
        'reference_no',
        'description',
        'cash_in',
        'cash_out',
        'running_balance',
        'created_by',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
