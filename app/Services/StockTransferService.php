<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\LocationStock;
use App\Models\Batch;
use App\Models\Product;
use App\Models\Outlet;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\PurchaseOrder;

class StockTransferService
{
    /**
     * Allowed State Machine Status Transitions
     */
    protected static array $allowedTransitions = [
        StockTransfer::STATUS_DRAFT => [
            StockTransfer::STATUS_APPROVED,
            StockTransfer::STATUS_DISPATCHED,
            StockTransfer::STATUS_IN_TRANSIT,
            StockTransfer::STATUS_CANCELLED
        ],
        StockTransfer::STATUS_APPROVED => [
            StockTransfer::STATUS_DISPATCHED,
            StockTransfer::STATUS_IN_TRANSIT,
            StockTransfer::STATUS_CANCELLED
        ],
        StockTransfer::STATUS_DISPATCHED => [
            StockTransfer::STATUS_IN_TRANSIT,
            StockTransfer::STATUS_PARTIAL_RECEIPT,
            StockTransfer::STATUS_RECEIVED,
            StockTransfer::STATUS_REJECTED
        ],
        StockTransfer::STATUS_IN_TRANSIT => [
            StockTransfer::STATUS_PARTIAL_RECEIPT,
            StockTransfer::STATUS_RECEIVED,
            StockTransfer::STATUS_REJECTED
        ],
        StockTransfer::STATUS_PARTIAL_RECEIPT => [
            StockTransfer::STATUS_PARTIAL_RECEIPT,
            StockTransfer::STATUS_RECEIVED
        ],
        StockTransfer::STATUS_RECEIVED => [], // Terminal
        StockTransfer::STATUS_CANCELLED => [], // Terminal
        StockTransfer::STATUS_REJECTED => [],  // Terminal
    ];

    /**
     * Validate State Machine Transition
     */
    public static function validateStatusTransition(string $currentStatus, string $targetStatus): void
    {
        if ($currentStatus === $targetStatus) {
            if ($currentStatus === StockTransfer::STATUS_RECEIVED) {
                throw new \Exception("INVALID STATUS TRANSITION: Stock Transfer is already RECEIVED and completed. Double receipt is blocked.");
            }
            if ($currentStatus === StockTransfer::STATUS_PARTIAL_RECEIPT) {
                return; // Re-entering partial receipt is allowed
            }
            throw new \Exception("INVALID STATUS TRANSITION: Transfer is already in status '{$currentStatus}'.");
        }

        $allowed = self::$allowedTransitions[$currentStatus] ?? [];
        if (!in_array($targetStatus, $allowed)) {
            throw new \Exception("INVALID STATUS TRANSITION: Cannot change transfer status from '{$currentStatus}' to '{$targetStatus}'. Transition blocked.");
        }
    }

    /**
     * Create a new Stock Transfer (DRAFT or APPROVED)
     */
    public function createTransfer(array $data, ?User $user = null): StockTransfer
    {
        $user = $user ?: Auth::user();

        return DB::transaction(function () use ($data, $user) {
            $sourceOutletId = $data['source_outlet_id'] ?? 1;
            $destOutletId = $data['destination_outlet_id'];
            
            $sourceOutlet = Outlet::find($sourceOutletId);
            $destOutlet = Outlet::findOrFail($destOutletId);

            $sourceName = $sourceOutlet ? $sourceOutlet->store_name : 'Central Warehouse';
            $destName = $destOutlet->store_name;

            $status = $data['status'] ?? StockTransfer::STATUS_DRAFT;

            $transfer = StockTransfer::create([
                'transfer_number' => StockTransfer::generateNextTransferNumber(),
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'source_location' => $sourceName,
                'source_outlet_id' => $sourceOutletId,
                'source_outlet_name' => $sourceName,
                'destination_outlet_id' => $destOutletId,
                'destination_outlet_name' => $destName,
                'status' => $status,
                'dispatched_by' => $user ? $user->id : null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $batch = Batch::findOrFail($item['batch_id']);
                $transferQty = (int) $item['transfer_qty'];

                if ($transferQty <= 0) {
                    throw new \Exception("Transfer quantity must be greater than zero for product {$product->name}.");
                }

                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $product->id,
                    'batch_id' => $batch->id,
                    'batch_no' => $batch->batch_no,
                    'expiry_date' => $batch->expiry_date,
                    'transfer_qty' => $transferQty,
                    'received_qty' => 0,
                    'pending_qty' => $transferQty,
                ]);
            }

            log_activity('Stock Transfer', 'Transfer Created', "Created Stock Transfer {$transfer->transfer_number} from {$sourceName} to {$destName} (Status: {$status}).", $sourceOutletId);

            return $transfer;
        });
    }

    /**
     * Dispatch Stock Transfer (Source Stock Decrement -> In-Transit Ledger)
     */
    public function dispatchTransfer($transferId, ?User $user = null): StockTransfer
    {
        $user = $user ?: Auth::user();

        return DB::transaction(function () use ($transferId, $user) {
            $transfer = StockTransfer::with('items.batch', 'items.product')->where('id', $transferId)->lockForUpdate()->firstOrFail();

            self::validateStatusTransition($transfer->status, StockTransfer::STATUS_IN_TRANSIT);

            $sourceOutletId = $transfer->source_outlet_id ?: 1;

            foreach ($transfer->items as $item) {
                $batch = Batch::where('id', $item->batch_id)->lockForUpdate()->firstOrFail();
                $transferQty = $item->transfer_qty;

                // Check source stock
                $availableStock = $batch->getStockForOutlet($sourceOutletId);
                if ($availableStock < $transferQty) {
                    throw new \Exception("INSUFFICIENT SOURCE STOCK: Batch '{$batch->batch_no}' has {$availableStock} units available at source outlet, but {$transferQty} requested for dispatch.");
                }

                // Decrement source physical stock
                $batch->decrementLocationStock($sourceOutletId, $transferQty);
            }

            $oldStatus = $transfer->status;
            $transfer->update([
                'status' => StockTransfer::STATUS_IN_TRANSIT,
                'dispatched_by' => $user ? $user->id : Auth::id(),
                'dispatched_at' => Carbon::now(),
            ]);

            log_activity('Stock Transfer', 'Stock Dispatched', "Stock Transfer {$transfer->transfer_number} dispatched from {$transfer->source_outlet_name} to {$transfer->destination_outlet_name}. Status: {$oldStatus} -> IN_TRANSIT. Stock moved to In-Transit.", $sourceOutletId);

            return $transfer;
        });
    }

    public function receiveTransfer($transferId, array $receivedItems, ?User $user = null, ?int $userOutletId = null): StockTransfer
    {
        return $this->receiveStockPartialOrFull($transferId, $receivedItems, $user, $userOutletId);
    }

    /**
     * Receive Stock Transfer (Partial or Full)
     */
    public function receiveStockPartialOrFull($transferId, array $receivedItems, ?User $user = null, ?int $userOutletId = null): StockTransfer
    {
        $user = $user ?: Auth::user();

        return DB::transaction(function () use ($transferId, $receivedItems, $user, $userOutletId) {
            $transfer = StockTransfer::with('items.batch', 'items.product')->where('id', $transferId)->lockForUpdate()->firstOrFail();

            if ($transfer->status === StockTransfer::STATUS_RECEIVED) {
                throw new \Exception("INVALID STATUS TRANSITION: Stock Transfer {$transfer->transfer_number} is already RECEIVED and completed. Double receipt is blocked.");
            }

            if (!in_array($transfer->status, [StockTransfer::STATUS_DISPATCHED, StockTransfer::STATUS_IN_TRANSIT, StockTransfer::STATUS_PARTIAL_RECEIPT])) {
                throw new \Exception("INVALID STATUS TRANSITION: Cannot receive stock for transfer in status '{$transfer->status}'. Stock must be DISPATCHED or IN_TRANSIT.");
            }

            // Authorization Guard
            if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
                $effectiveOutlet = $userOutletId ?: ($user->outlet_id ?? null);
                if ($effectiveOutlet && (int) $transfer->destination_outlet_id !== (int) $effectiveOutlet) {
                    throw new \Exception("UNAUTHORIZED ACCESS: Stock Transfer {$transfer->transfer_number} belongs to outlet #{$transfer->destination_outlet_id}, but current user is assigned to outlet #{$effectiveOutlet}.");
                }
            }

            // Determine target status
            $hasAnyReceived = false;
            $allCompleted = true;

            // Map received input quantities and physical locations
            $inputMap = [];
            foreach ($receivedItems as $rec) {
                $inputMap[$rec['item_id']] = [
                    'received_qty' => (int) ($rec['received_qty'] ?? 0),
                    'notes' => $rec['notes'] ?? null,
                    'destination_rack' => $rec['destination_rack'] ?? $rec['rack'] ?? null,
                    'destination_shelf' => $rec['destination_shelf'] ?? $rec['shelf'] ?? null,
                    'destination_bin' => $rec['destination_bin'] ?? $rec['bin'] ?? null,
                ];
            }

            foreach ($transfer->items as $tItem) {
                $recData = $inputMap[$tItem->id] ?? ['received_qty' => $tItem->pending_qty, 'notes' => null];
                $inputQty = $recData['received_qty'];

                if ($inputQty < 0) {
                    throw new \Exception("INVALID QUANTITY: Received quantity cannot be negative for product {$tItem->product->name}.");
                }

                if ($inputQty > $tItem->pending_qty) {
                    throw new \Exception("EXCESS RECEIPT BLOCKED: Product '{$tItem->product->name}' (Batch '{$tItem->batch_no}') has {$tItem->pending_qty} pending units. Attempted receipt of {$inputQty} units is prohibited.");
                }

                if ($inputQty > 0) {
                    $hasAnyReceived = true;

                    // Increment destination outlet location stock
                    $origBatch = Batch::find($tItem->batch_id);
                    $mrp = $origBatch ? $origBatch->mrp : 100;
                    $purRate = $origBatch ? $origBatch->purchase_rate : 70;
                    $sellingPrice = $origBatch ? $origBatch->selling_price : 90;

                    $destBatch = Batch::where('product_id', $tItem->product_id)
                        ->where('batch_no', $tItem->batch_no)
                        ->first();

                    $destRack = $recData['destination_rack'] ?? $recData['rack'] ?? null;
                    $destShelf = $recData['destination_shelf'] ?? $recData['shelf'] ?? null;
                    $destBin = $recData['destination_bin'] ?? $recData['bin'] ?? null;

                    if ($destBatch) {
                        $destBatch->incrementLocationStock($transfer->destination_outlet_id, $inputQty);
                        if ($tItem->expiry_date) {
                            $destBatch->update(['expiry_date' => $tItem->expiry_date]);
                        }
                    } else {
                        $destBatch = Batch::create([
                            'product_id' => $tItem->product_id,
                            'batch_no' => $tItem->batch_no,
                            'expiry_date' => $tItem->expiry_date ?: date('Y-m-d', strtotime('+2 years')),
                            'purchase_rate' => $purRate,
                            'mrp' => $mrp,
                            'selling_price' => $sellingPrice,
                            'stock_qty' => 0,
                            'status' => 'active',
                            'is_active' => true,
                            'created_by' => $user ? $user->id : null,
                        ]);
                        $destBatch->incrementLocationStock($transfer->destination_outlet_id, $inputQty);
                    }

                    if (!empty($destRack) && !empty($destShelf)) {
                        $destLs = $destBatch->locationStockFor($transfer->destination_outlet_id);
                        $destLs->assignLocation($destRack, $destShelf, $destBin);
                    }

                    // Recalculate Shortbook threshold
                    ShortbookService::recalculate($tItem->product_id, 'Stock Transfer Received');
                }

                // Update item quantities
                $newReceivedTotal = $tItem->received_qty + $inputQty;
                $newPendingTotal = max(0, $tItem->transfer_qty - $newReceivedTotal);
                $discrepancy = $newPendingTotal;

                $tItem->update([
                    'received_qty' => $newReceivedTotal,
                    'pending_qty' => $newPendingTotal,
                    'discrepancy_qty' => $discrepancy,
                    'notes' => $recData['notes'] ?: $tItem->notes,
                ]);

                if ($newPendingTotal > 0) {
                    $allCompleted = false;
                }
            }

            $targetStatus = $allCompleted ? StockTransfer::STATUS_RECEIVED : StockTransfer::STATUS_PARTIAL_RECEIPT;
            self::validateStatusTransition($transfer->status, $targetStatus);

            $oldStatus = $transfer->status;
            $transfer->update([
                'status' => $targetStatus,
                'received_by' => $user ? $user->id : Auth::id(),
                'received_at' => Carbon::now(),
            ]);

            // Sync Purchase Order status if linked
            if ($transfer->purchase_order_id) {
                $po = PurchaseOrder::find($transfer->purchase_order_id);
                if ($po) {
                    $poStatus = $allCompleted ? 'COMPLETED' : 'PROCESSING';
                    $po->update([
                        'status' => $poStatus,
                        'completed_at' => $allCompleted ? Carbon::now() : $po->completed_at,
                    ]);
                }
            }

            log_activity('Stock Transfer', 'Stock Received', "Transfer {$transfer->transfer_number} received at {$transfer->destination_outlet_name}. Status: {$oldStatus} -> {$targetStatus}. Destination stock updated.", $transfer->destination_outlet_id);

            return $transfer;
        });
    }

    /**
     * Cancel Transfer (Only allowed before Dispatch)
     */
    public function cancelTransfer($transferId, ?User $user = null): StockTransfer
    {
        $user = $user ?: Auth::user();

        return DB::transaction(function () use ($transferId, $user) {
            $transfer = StockTransfer::where('id', $transferId)->lockForUpdate()->firstOrFail();

            if (in_array($transfer->status, [StockTransfer::STATUS_DISPATCHED, StockTransfer::STATUS_IN_TRANSIT, StockTransfer::STATUS_PARTIAL_RECEIPT, StockTransfer::STATUS_RECEIVED])) {
                throw new \Exception("CANCELLATION BLOCKED: Stock Transfer {$transfer->transfer_number} has already been dispatched or received. A controlled return/reversal workflow is required.");
            }

            self::validateStatusTransition($transfer->status, StockTransfer::STATUS_CANCELLED);

            $oldStatus = $transfer->status;
            $transfer->update([
                'status' => StockTransfer::STATUS_CANCELLED,
                'cancelled_by' => $user ? $user->id : Auth::id(),
                'cancelled_at' => Carbon::now(),
            ]);

            log_activity('Stock Transfer', 'Transfer Cancelled', "Stock Transfer {$transfer->transfer_number} was cancelled. Status: {$oldStatus} -> CANCELLED.", $transfer->source_outlet_id);

            return $transfer;
        });
    }

    /**
     * Generate In-Transit Stock Report
     */
    public function getInTransitReport(array $filters = [])
    {
        $query = StockTransfer::with('items.product', 'items.batch', 'sourceOutlet', 'destinationOutlet')
            ->whereIn('status', [StockTransfer::STATUS_DISPATCHED, StockTransfer::STATUS_IN_TRANSIT, StockTransfer::STATUS_PARTIAL_RECEIPT]);

        if (!empty($filters['source_outlet_id'])) {
            $query->where('source_outlet_id', $filters['source_outlet_id']);
        }

        if (!empty($filters['destination_outlet_id'])) {
            $query->where('destination_outlet_id', $filters['destination_outlet_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('dispatched_at', 'desc')->get();
    }
}
