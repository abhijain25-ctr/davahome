<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TallyLedgerMapping extends Model
{
    protected $table = 'tally_ledger_mappings';

    protected $fillable = [
        'outlet_id',
        'mapping_key',
        'ledger_name',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
