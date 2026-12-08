<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransfer extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'dispatched_at' => 'datetime',
        'received_at' => 'datetime',
        'approved_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    // Allowed status values
    const STATUS_DRAFT = 'DRAFT';
    const STATUS_APPROVED = 'APPROVED';
    const STATUS_DISPATCHED = 'DISPATCHED';
    const STATUS_IN_TRANSIT = 'IN_TRANSIT';
    const STATUS_PARTIAL_RECEIPT = 'PARTIAL_RECEIPT';
    const STATUS_RECEIVED = 'RECEIVED';
    const STATUS_CANCELLED = 'CANCELLED';
    const STATUS_REJECTED = 'REJECTED';

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class, 'stock_transfer_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function sourceOutlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'source_outlet_id');
    }

    public function destinationOutlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'destination_outlet_id');
    }

    public function dispatchedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }

    public function receivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function getTotalDispatchedQtyAttribute(): int
    {
        return (int) $this->items()->sum('transfer_qty');
    }

    public function getTotalReceivedQtyAttribute(): int
    {
        return (int) $this->items()->sum('received_qty');
    }

    public function getTotalPendingQtyAttribute(): int
    {
        return (int) $this->items()->sum('pending_qty');
    }

    public function getInTransitQtyAttribute(): int
    {
        if (in_array($this->status, [self::STATUS_DISPATCHED, self::STATUS_IN_TRANSIT, self::STATUS_PARTIAL_RECEIPT])) {
            return $this->total_pending_qty;
        }
        return 0;
    }

    public static function generateNextTransferNumber(): string
    {
        $year = date('Y');
        $prefix = "TRF-{$year}-";

        $allTransfers = self::pluck('transfer_number');
        $maxSeq = 0;

        foreach ($allTransfers as $numStr) {
            if (empty($numStr)) continue;
            if (preg_match('/(\d+)$/', $numStr, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        return $prefix . str_pad($nextSeq, 5, '0', STR_PAD_LEFT);
    }
}
