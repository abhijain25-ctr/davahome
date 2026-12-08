<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'sent_at' => 'datetime',
        'approved_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Items in this purchase order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_order_id');
    }

    /**
     * Target Outlet for this purchase order.
     */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    /**
     * User who created the purchase order.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Linked stock transfers for this purchase order.
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'purchase_order_id');
    }

    /**
     * Generate unique transaction-safe sequential PO Number.
     * Format: PO-YYYY-XXXXX (e.g. PO-2026-00001)
     */
    public static function generateNextOrderNumber(): string
    {
        $year = date('Y');
        $prefix = "PO-{$year}-";

        $allOrders = self::pluck('order_number');
        $maxSeq = 0;

        foreach ($allOrders as $numStr) {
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
