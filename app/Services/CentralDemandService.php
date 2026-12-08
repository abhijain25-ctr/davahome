<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Batch;
use App\Models\Product;
use App\Models\Outlet;
use App\Models\User;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Services\StockTransferService;

use App\Models\SupplierProduct;
use App\Models\CentralProcurementRun;
use App\Models\CentralProcurementItem;
use App\Models\SupplierLedger;
use App\Services\SubledgerService;

class CentralDemandService
{
    protected StockTransferService $transferService;

    public function __construct(StockTransferService $transferService)
    {
        $this->transferService = $transferService;
    }

    /**
     * Step 82: Find eligible active supplier for a product.
     */
    public function getEligibleSupplierForProduct(int $productId): ?Supplier
    {
        // 1. Check SupplierProduct mapping
        $sp = SupplierProduct::with('supplier')
            ->where('product_id', $productId)
            ->where('status', 'active')
            ->whereHas('supplier', function ($q) {
                $q->where('status', 'active');
            })
            ->orderBy('is_preferred', 'desc')
            ->first();

        if ($sp && $sp->supplier) {
            return $sp->supplier;
        }

        // 2. Fallback to historical purchase item from active supplier
        $lastPurItem = PurchaseItem::where('product_id', $productId)
            ->whereHas('purchase.supplier', function ($q) {
                $q->where('status', 'active');
            })
            ->latest('id')
            ->first();

        if ($lastPurItem && $lastPurItem->purchase && $lastPurItem->purchase->supplier) {
            return $lastPurItem->purchase->supplier;
        }

        // 3. Fallback to any active supplier if available
        $defaultActive = Supplier::where('status', 'active')->first();
        return $defaultActive ?: null;
    }

    /**
     * Step 82: Create Supplier-Wise Consolidated Draft PO Run from Outlet Shortfalls.
     */
    public function createConsolidatedProcurementRun(?array $poIds = null, ?User $user = null): CentralProcurementRun
    {
        $user = $user ?: Auth::user();

        return DB::transaction(function () use ($poIds, $user) {
            $query = PurchaseOrder::with(['items.product', 'outlet'])
                ->whereIn('status', ['SENT', 'APPROVED', 'PROCESSING']);

            if (!empty($poIds)) {
                $query->whereIn('id', $poIds);
            }

            $pos = $query->get();
            if ($pos->isEmpty()) {
                throw new \Exception("No eligible open indents/POs found for consolidation.");
            }

            $demandBySku = [];

            foreach ($pos as $po) {
                foreach ($po->items as $item) {
                    $pId = $item->product_id;
                    if (!isset($demandBySku[$pId])) {
                        $demandBySku[$pId] = [
                            'product_id' => $pId,
                            'product' => $item->product,
                            'product_name' => $item->product ? $item->product->name : $item->product_name_snapshot,
                            'total_demand_qty' => 0,
                            'outlet_breakdown' => [],
                        ];
                    }
                    $demandBySku[$pId]['total_demand_qty'] += $item->order_qty;
                    $demandBySku[$pId]['outlet_breakdown'][] = [
                        'po_id' => $po->id,
                        'po_number' => $po->order_number,
                        'outlet_id' => $po->outlet_id,
                        'outlet_name' => $po->outlet_name_snapshot,
                        'requested_qty' => $item->order_qty,
                    ];
                }
            }

            $runNumber = 'PR-' . date('Ymd') . '-' . strtoupper(Str::random(4));
            $totalSkus = 0;
            $totalShortfall = 0;
            $totalEstimatedAmt = 0;

            $run = CentralProcurementRun::create([
                'run_number' => $runNumber,
                'status' => 'DRAFT_PO',
                'created_by' => $user ? $user->id : 1,
            ]);

            foreach ($demandBySku as $skuData) {
                $pId = $skuData['product_id'];
                $totalDemand = $skuData['total_demand_qty'];

                // Get Central Warehouse available stock (outlet_id = 1)
                $centralAvailable = 0;
                $whBatches = Batch::where('product_id', $pId)->get();
                foreach ($whBatches as $b) {
                    $centralAvailable += $b->getStockForOutlet(1);
                }

                $shortfall = max(0, $totalDemand - $centralAvailable);
                if ($shortfall <= 0) {
                    continue; // Stock fully available in Central Warehouse, no supplier PO needed
                }

                $supplier = $this->getEligibleSupplierForProduct($pId);

                $product = $skuData['product'];
                $unitPrice = $product ? ($product->purchase_rate ?? 50) : 50;
                $mrp = $product ? ($product->mrp ?? 100) : 100;
                $ptr = $unitPrice;
                $itemTotal = $shortfall * $unitPrice;

                $status = $supplier ? 'DRAFT_PO' : 'SUPPLIER_MAPPING_REQUIRED';

                CentralProcurementItem::create([
                    'procurement_run_id' => $run->id,
                    'product_id' => $pId,
                    'supplier_id' => $supplier ? $supplier->id : null,
                    'product_name' => $skuData['product_name'],
                    'total_demand_qty' => $totalDemand,
                    'central_stock_allocated_qty' => min($totalDemand, $centralAvailable),
                    'shortfall_qty' => $shortfall,
                    'proposed_qty' => $shortfall,
                    'received_qty' => 0,
                    'unit_price' => $unitPrice,
                    'ptr' => $ptr,
                    'mrp' => $mrp,
                    'total_amount' => $itemTotal,
                    'status' => $status,
                    'outlet_demand_breakdown' => $skuData['outlet_breakdown'],
                ]);

                $totalSkus++;
                $totalShortfall += $shortfall;
                $totalEstimatedAmt += $itemTotal;
            }

            $run->update([
                'total_skus' => $totalSkus,
                'total_shortfall_qty' => $totalShortfall,
                'total_estimated_amount' => $totalEstimatedAmt,
            ]);

            log_activity('Central Supply Chain', 'Procurement Run Created', "Created Procurement Run {$runNumber} with {$totalSkus} SKUs (Shortfall: {$totalShortfall} units).", 1);

            return $run;
        });
    }

    /**
     * Step 82: Admin Approval of Consolidated Procurement Run -> Generates Supplier POs.
     */
    public function approveConsolidatedProcurementRun(int $runId, array $itemModifications = [], ?User $admin = null): array
    {
        $admin = $admin ?: Auth::user();
        if ($admin && method_exists($admin, 'isAdmin') && !$admin->isAdmin()) {
            throw new \Exception("UNAUTHORIZED ACCESS: Only authorized Admin users can approve procurement runs.");
        }

        return DB::transaction(function () use ($runId, $itemModifications, $admin) {
            $run = CentralProcurementRun::with('items.product', 'items.supplier')->lockForUpdate()->findOrFail($runId);

            if ($run->status === 'APPROVED') {
                throw new \Exception("Procurement Run {$run->run_number} is already APPROVED.");
            }

            // Apply item modifications if provided
            $modMap = [];
            foreach ($itemModifications as $m) {
                $modMap[$m['item_id']] = $m;
            }

            foreach ($run->items as $item) {
                if (isset($modMap[$item->id])) {
                    $m = $modMap[$item->id];
                    $newSuppId = $m['supplier_id'] ?? $item->supplier_id;
                    $newQty = (int) ($m['proposed_qty'] ?? $item->proposed_qty);
                    $newPrice = (float) ($m['unit_price'] ?? $item->unit_price);
                    $reason = $m['override_reason'] ?? $item->override_reason;

                    if ($newQty > $item->shortfall_qty && empty($reason)) {
                        throw new \Exception("OVER-BUY OVERRIDE REQUIRED: Proposed quantity ({$newQty}) exceeds shortfall ({$item->shortfall_qty}) for {$item->product_name}. Reason required.");
                    }

                    if ($newQty < 0) {
                        throw new \Exception("INVALID QUANTITY: Proposed quantity cannot be negative.");
                    }

                    $item->update([
                        'supplier_id' => $newSuppId,
                        'proposed_qty' => $newQty,
                        'unit_price' => $newPrice,
                        'total_amount' => $newQty * $newPrice,
                        'override_reason' => $reason,
                        'status' => $newSuppId ? 'DRAFT_PO' : 'SUPPLIER_MAPPING_REQUIRED',
                    ]);
                }

                if (!$item->supplier_id) {
                    throw new \Exception("SUPPLIER MAPPING REQUIRED: Product '{$item->product_name}' has no assigned supplier. Assign a supplier before approval.");
                }

                $supp = Supplier::find($item->supplier_id);
                if (!$supp || $supp->status !== 'active') {
                    throw new \Exception("INACTIVE SUPPLIER BLOCKED: Assigned supplier for product '{$item->product_name}' is inactive or deleted.");
                }
            }

            // Group items by supplier to generate Supplier POs
            $itemsBySupplier = $run->items->groupBy('supplier_id');
            $createdPurchases = [];

            foreach ($itemsBySupplier as $supplierId => $items) {
                $supp = Supplier::find($supplierId);
                $purNo = 'PO-SUPP-' . strtoupper(Str::random(6));
                $totalAmt = $items->sum('total_amount');

                $purchase = Purchase::create([
                    'purchase_no' => $purNo,
                    'invoice_no' => 'PENDING-INV-' . strtoupper(Str::random(4)),
                    'invoice_date' => date('Y-m-d'),
                    'outlet_id' => 1, // Central Warehouse
                    'supplier_id' => $supplierId,
                    'total_amount' => $totalAmt,
                    'status' => 'Pending',
                    'created_by' => $admin ? $admin->id : 1,
                ]);

                foreach ($items as $item) {
                    PurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'product_id' => $item->product_id,
                        'batch_no' => 'PENDING-SUPPLIER-BATCH',
                        'expiry_date' => date('Y-m-d', strtotime('+2 years')),
                        'quantity' => $item->proposed_qty,
                        'purchase_rate' => $item->unit_price,
                        'unit_price' => $item->unit_price,
                        'mrp' => $item->mrp ?: 100,
                        'total_amount' => $item->total_amount,
                    ]);

                    $item->update([
                        'purchase_id' => $purchase->id,
                        'status' => 'APPROVED',
                    ]);
                }

                $createdPurchases[] = $purchase;
            }

            $run->update([
                'status' => 'APPROVED',
                'approved_by' => $admin ? $admin->id : 1,
                'approved_at' => Carbon::now(),
            ]);

            log_activity('Central Supply Chain', 'Procurement Approved', "Approved Procurement Run {$run->run_number}. Created " . count($createdPurchases) . " Supplier POs.", 1);

            return [
                'procurement_run' => $run,
                'supplier_purchases' => $createdPurchases,
            ];
        });
    }

    /**
     * Step 82: Receive Supplier Stock at Central Warehouse.
     */
    public function receiveCentralWarehouseSupplierStock(int $purchaseId, array $receivedItems, ?User $admin = null): Purchase
    {
        $admin = $admin ?: Auth::user();
        if ($admin && method_exists($admin, 'isAdmin') && !$admin->isAdmin()) {
            throw new \Exception("UNAUTHORIZED ACCESS: Only authorized Admin users can receive supplier stock.");
        }

        return DB::transaction(function () use ($purchaseId, $receivedItems, $admin) {
            $purchase = Purchase::with(['items.product', 'supplier'])->lockForUpdate()->findOrFail($purchaseId);

            if ($purchase->status === 'Completed' || $purchase->status === 'RECEIVED') {
                throw new \Exception("DUPLICATE RECEIPT BLOCKED: Supplier Purchase {$purchase->purchase_no} has already been fully received.");
            }

            $recMap = [];
            foreach ($receivedItems as $r) {
                $recMap[$r['item_id']] = $r;
            }

            $allCompleted = true;
            $hasAnyReceived = false;

            foreach ($purchase->items as $pItem) {
                $recData = $recMap[$pItem->id] ?? ['received_qty' => $pItem->quantity, 'batch_no' => null, 'expiry_date' => null];
                $inputQty = (int) ($recData['received_qty'] ?? 0);
                $batchNo = !empty($recData['batch_no']) ? $recData['batch_no'] : ('B-SUPP-' . date('Ym') . '-' . Str::random(4));
                $expDate = !empty($recData['expiry_date']) ? $recData['expiry_date'] : date('Y-m-d', strtotime('+2 years'));

                $pendingQty = max(0, $pItem->quantity - ($pItem->received_qty ?? 0));

                if ($inputQty < 0) {
                    throw new \Exception("INVALID QUANTITY: Received quantity cannot be negative for product {$pItem->product->name}.");
                }

                if ($inputQty > $pendingQty) {
                    throw new \Exception("EXCESS RECEIPT BLOCKED: Attempted receipt of {$inputQty} units exceeds pending quantity ({$pendingQty}) for product {$pItem->product->name}.");
                }

                if ($inputQty > 0) {
                    $hasAnyReceived = true;

                    // Create or find Batch for Central Warehouse
                    $batch = Batch::firstOrCreate([
                        'product_id' => $pItem->product_id,
                        'batch_no' => $batchNo,
                    ], [
                        'expiry_date' => $expDate,
                        'purchase_rate' => $pItem->purchase_rate,
                        'mrp' => $pItem->mrp ?: 100,
                        'selling_price' => ($pItem->mrp ?: 100) * 0.9,
                        'stock_qty' => 0,
                        'status' => 'active',
                        'is_active' => true,
                    ]);

                    // Increment Central Warehouse LocationStock (outlet_id = 1)
                    $batch->incrementLocationStock(1, $inputQty);

                    // Update cumulative received quantity on PurchaseItem
                    $pItem->increment('received_qty', $inputQty);

                    // Recalculate Shortbook threshold
                    ShortbookService::recalculate($pItem->product_id, 'Supplier Purchase Received');
                }

                $freshItem = PurchaseItem::find($pItem->id);
                if ($freshItem->received_qty < $freshItem->quantity) {
                    $allCompleted = false;
                }
            }

            $targetStatus = $allCompleted ? 'Completed' : 'PARTIALLY_RECEIVED';
            $purchase->update([
                'status' => $targetStatus,
                'updated_at' => Carbon::now(),
            ]);

            // Post to Supplier Subledger (Credit Supplier Payable)
            if ($hasAnyReceived) {
                SubledgerService::recordSupplierPurchaseCredit($purchase);
            }

            log_activity('Central Warehouse', 'Supplier Stock Received', "Received Supplier PO {$purchase->purchase_no} at Central Warehouse. Status: {$targetStatus}.", 1);

            return $purchase;
        });
    }

    /**
     * Part B: Consolidate Outlet Demands across approved/sent POs.
     */
    public function consolidateOutletDemand(): array
    {
        $pendingPOs = PurchaseOrder::with(['items.product', 'outlet'])
            ->whereIn('status', ['SENT', 'APPROVED', 'PROCESSING'])
            ->get();

        $consolidated = [];

        foreach ($pendingPOs as $po) {
            foreach ($po->items as $item) {
                $prodId = $item->product_id;
                if (!isset($consolidated[$prodId])) {
                    $consolidated[$prodId] = [
                        'product_id' => $prodId,
                        'product_name' => $item->product ? $item->product->name : $item->product_name_snapshot,
                        'product_code' => $item->product_code,
                        'total_requested_qty' => 0,
                        'central_available_stock' => 0,
                        'outlet_breakdown' => [],
                    ];

                    $centralBatchList = Batch::where('product_id', $prodId)->get();
                    $centralAvailable = 0;
                    foreach ($centralBatchList as $cb) {
                        $centralAvailable += $cb->getStockForOutlet(1); // Central Warehouse = Outlet 1
                    }
                    $consolidated[$prodId]['central_available_stock'] = $centralAvailable;
                }

                $consolidated[$prodId]['total_requested_qty'] += $item->order_qty;
                $consolidated[$prodId]['outlet_breakdown'][] = [
                    'po_id' => $po->id,
                    'po_number' => $po->order_number,
                    'outlet_id' => $po->outlet_id,
                    'outlet_name' => $po->outlet_name_snapshot,
                    'order_qty' => $item->order_qty,
                ];
            }
        }

        return array_values($consolidated);
    }

    /**
     * Parts B, C, D: Allocate Central Stock & Calculate Shortfall Requirement.
     */
    public function allocateCentralStockAndCalculateShortfall(int $purchaseOrderId, ?User $user = null): array
    {
        $user = $user ?: Auth::user();

        return DB::transaction(function () use ($purchaseOrderId, $user) {
            $po = PurchaseOrder::with('items.product.batches')->lockForUpdate()->findOrFail($purchaseOrderId);

            if (in_array($po->status, ['DISPATCHED', 'COMPLETED', 'CANCELLED'])) {
                throw new \Exception("Purchase Order {$po->order_number} has already been processed.");
            }

            $sourceOutlet = Outlet::find(1) ?? Outlet::first();
            $destOutlet = Outlet::find($po->outlet_id) ?? Outlet::first();

            $sourceGstin = $sourceOutlet ? $sourceOutlet->gstin : null;
            $destGstin = $destOutlet ? $destOutlet->gstin : null;

            $transferType = ($sourceGstin && $destGstin && strtoupper(trim($sourceGstin)) === strtoupper(trim($destGstin)))
                ? 'SAME_GST'
                : 'DIFFERENT_GST';

            $allocatedItems = [];
            $totalAllocatedQty = 0;
            $totalShortfallQty = 0;

            $now = Carbon::now()->startOfDay();

            foreach ($po->items as $item) {
                $requestedQty = $item->order_qty;
                if ($requestedQty <= 0) continue;

                // Find Central Warehouse batches (FIFO by expiry)
                $batches = Batch::where('product_id', $item->product_id)
                    ->whereDate('expiry_date', '>=', $now)
                    ->where('status', 'active')
                    ->orderBy('expiry_date', 'asc')
                    ->lockForUpdate()
                    ->get();

                $remainingNeeded = $requestedQty;
                $itemAllocated = 0;

                foreach ($batches as $batch) {
                    if ($remainingNeeded <= 0) break;

                    $whAvailable = $batch->getStockForOutlet(1);
                    if ($whAvailable <= 0) continue;

                    $takeQty = min($whAvailable, $remainingNeeded);
                    $itemAllocated += $takeQty;
                    $remainingNeeded -= $takeQty;

                    $allocatedItems[] = [
                        'product_id' => $item->product_id,
                        'batch_id' => $batch->id,
                        'batch_no' => $batch->batch_no,
                        'expiry_date' => $batch->expiry_date,
                        'transfer_qty' => $takeQty,
                    ];
                }

                $itemShortfall = max(0, $requestedQty - $itemAllocated);

                $item->update([
                    'fulfilled_qty' => $itemAllocated,
                    'shortfall_qty' => $itemShortfall,
                ]);

                $totalAllocatedQty += $itemAllocated;
                $totalShortfallQty += $itemShortfall;
            }

            $transfer = null;
            if (count($allocatedItems) > 0) {
                // Create & Dispatch Stock Transfer from Central Warehouse
                $transferData = [
                    'source_outlet_id' => 1,
                    'destination_outlet_id' => $po->outlet_id,
                    'purchase_order_id' => $po->id,
                    'items' => $allocatedItems,
                    'notes' => "Central Warehouse Allocation for PO {$po->order_number}",
                    'status' => StockTransfer::STATUS_DRAFT
                ];

                $transfer = $this->transferService->createTransfer($transferData, $user);
                
                $transfer->update([
                    'transfer_type' => $transferType,
                    'source_gstin' => $sourceGstin,
                    'destination_gstin' => $destGstin,
                ]);

                $this->transferService->dispatchTransfer($transfer->id, $user);
            }

            $poStatus = ($totalShortfallQty > 0) ? 'PROCESSING' : 'DISPATCHED';
            $po->update([
                'status' => $poStatus,
                'dispatched_at' => Carbon::now(),
            ]);

            log_activity('Central Supply Chain', 'Demand Allocated', "PO {$po->order_number} allocated from Central Stock. Allocated: {$totalAllocatedQty}, Shortfall: {$totalShortfallQty}. Transfer Type: {$transferType}.", 1);

            return [
                'purchase_order' => $po,
                'stock_transfer' => $transfer,
                'allocated_qty' => $totalAllocatedQty,
                'shortfall_qty' => $totalShortfallQty,
                'transfer_type' => $transferType,
            ];
        });
    }

    /**
     * Part C & P: Generate Central Supplier Procurement Requirement for Shortfalls.
     */
    public function generateCentralProcurementRequirement(int $productId, int $shortfallQty, ?int $supplierId = null): Purchase
    {
        return DB::transaction(function () use ($productId, $shortfallQty, $supplierId) {
            $product = Product::findOrFail($productId);
            $admin = User::where('role', 'admin')->first();

            $supplier = $supplierId ? Supplier::find($supplierId) : Supplier::first();
            if (!$supplier) {
                $supplier = Supplier::create([
                    'name' => 'Default Central Supplier',
                    'company_name' => 'Pharma Supply Corp',
                    'phone' => '9876543210',
                    'status' => 'active'
                ]);
            }

            $purchaseNo = 'PUR-CENTRAL-' . strtoupper(Str::random(6));
            $purchase = Purchase::create([
                'purchase_no' => $purchaseNo,
                'invoice_no' => 'INV-SUPP-' . strtoupper(Str::random(5)),
                'invoice_date' => date('Y-m-d'),
                'outlet_id' => 1, // Central Warehouse Receiving
                'supplier_id' => $supplier->id,
                'total_amount' => $shortfallQty * ($product->purchase_rate ?? 50),
                'status' => 'Pending',
                'created_by' => $admin ? $admin->id : 1
            ]);

            PurchaseItem::create([
                'purchase_id' => $purchase->id,
                'product_id' => $product->id,
                'batch_no' => 'PENDING-SUPPLIER-BATCH',
                'expiry_date' => date('Y-m-d', strtotime('+2 years')),
                'quantity' => $shortfallQty,
                'purchase_rate' => $product->purchase_rate ?? 50,
                'unit_price' => $product->purchase_rate ?? 50,
                'mrp' => $product->mrp ?? 100,
                'total_amount' => $shortfallQty * ($product->purchase_rate ?? 50),
            ]);

            log_activity('Central Supply Chain', 'Shortfall Supplier PO Created', "Created Central Supplier PO {$purchaseNo} for Product {$product->name} (Shortfall Qty: {$shortfallQty}).", 1);

            return $purchase;
        });
    }

    /**
     * Part J: Reserve Incoming Stock for Customer (Customer Hold).
     */
    public function reserveIncomingStockForCustomer(int $transferItemId, int $holdQty, int $customerId, string $customerName): StockTransferItem
    {
        return DB::transaction(function () use ($transferItemId, $holdQty, $customerId, $customerName) {
            $item = StockTransferItem::with('stockTransfer')->lockForUpdate()->findOrFail($transferItemId);

            if ($holdQty < 0) {
                throw new \Exception("Customer hold quantity cannot be negative.");
            }

            if ($holdQty > $item->pending_qty) {
                throw new \Exception("CUSTOMER HOLD BLOCKED: Cannot hold {$holdQty} units. Maximum incoming pending quantity is {$item->pending_qty}.");
            }

            $item->update([
                'customer_hold_qty' => $holdQty,
                'customer_id' => $customerId,
                'customer_name' => $customerName,
            ]);

            log_activity('Stock Transfer', 'Incoming Customer Hold', "Reserved {$holdQty} incoming units of {$item->batch_no} for Customer {$customerName} on Transfer #{$item->stock_transfer_id}.", $item->stockTransfer->destination_outlet_id);

            return $item;
        });
    }

    /**
     * Part F & K: Get Pharmacist Incoming Stock Dashboard & Items.
     */
    public function getIncomingStockForOutlet(int $outletId)
    {
        return StockTransfer::with(['items.product', 'items.batch', 'sourceOutlet', 'destinationOutlet'])
            ->where('destination_outlet_id', $outletId)
            ->whereIn('status', [StockTransfer::STATUS_DISPATCHED, StockTransfer::STATUS_IN_TRANSIT, StockTransfer::STATUS_PARTIAL_RECEIPT])
            ->orderBy('dispatched_at', 'desc')
            ->get();
    }
}
