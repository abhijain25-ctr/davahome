<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TallyExportedTransaction extends Model
{
    protected $table = 'tally_exported_transactions';

    protected $fillable = [
        'export_batch_id',
        'transaction_type',
        'transaction_id',
        'reference_no',
        'amount',
        'outlet_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(TallyExportBatch::class, 'export_batch_id');
    }
}
