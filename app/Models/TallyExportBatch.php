<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TallyExportBatch extends Model
{
    protected $table = 'tally_export_batches';

    protected $fillable = [
        'batch_number',
        'generated_by',
        'from_date',
        'to_date',
        'outlet_id',
        'transaction_count',
        'total_value',
        'file_name',
        'file_path',
        'checksum',
        'status',
        'summary_json',
        'filters_json',
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'total_value' => 'decimal:2',
        'transaction_count' => 'integer',
        'summary_json' => 'array',
        'filters_json' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function exportedTransactions(): HasMany
    {
        return $this->hasMany(TallyExportedTransaction::class, 'export_batch_id');
    }
}
