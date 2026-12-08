<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prescription extends Model
{
    use HasFactory;

    protected $fillable = [
        'prescription_number',
        'customer_id',
        'doctor_id',
        'doctor_name',
        'doctor_reg_no',
        'prescription_date',
        'file_path',
        'status',
        'notes',
        'verified_by',
        'verified_at',
        'created_by',
    ];

    protected $casts = [
        'prescription_date' => 'date',
        'verified_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'prescription_id');
    }

    public static function generateNextRxNumber(): string
    {
        $year = date('Y');
        $prefix = "RX-{$year}-";

        $maxSeq = 0;
        $all = static::where('prescription_number', 'LIKE', $prefix . '%')->pluck('prescription_number');
        foreach ($all as $numStr) {
            if (preg_match('/(\d+)$/', $numStr, $m)) {
                $val = (int) $m[1];
                if ($val > $maxSeq) $maxSeq = $val;
            }
        }

        return $prefix . str_pad($maxSeq + 1, 5, '0', STR_PAD_LEFT);
    }
}
