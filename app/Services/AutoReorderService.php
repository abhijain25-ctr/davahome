<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\LocationStock;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseSuggestion;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\User;
use App\Services\CentralDemandService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AutoReorderService
{
    protected CentralDemandService $demandService;

    public function __construct(CentralDemandService $demandService)
    {
        $this->demandService = $demandService;
    }

    /**
     * Run Automated Reorder Calculation & Suggestion Engine.
     * Iterates all active products (or filtered ones) and creates/updates purchase suggestions.
     */
    public function generateSuggestions(?array $productIds = null, string $generatedBy = 'SYSTEM', ?User $user = null): array
    {
        $user = $user ?: Auth::user();

        $query = Product::where('status', 'active');
        if (!empty($productIds)) {
            $query->whereIn('id', $productIds);
        }

        $products = $query->get();
        $generatedSuggestions = [];

        // Consolidate open outlet demands once for reference
        $openOutletDemands = $this->getOpenOutletDemandsByProduct();

        foreach ($products as $product) {
            $suggestion = $this->calculateAndSyncSuggestionForProduct($product, $openOutletDemands[$product->id] ?? [], $generatedBy, $user);
            if ($suggestion) {
                $generatedSuggestions[] = $suggestion;
            }
        }

        log_activity(
            'Procurement Engine',
            'Auto Reorder Run Completed',
            "Generated/Updated " . count($generatedSuggestions) . " purchase order suggestions.",
            1
        );

        return $generatedSuggestions;
    }

    /**
     * Calculate reorder stock & generate/update single product suggestion.
     */
    public function calculateAndSyncSuggestionForProduct(Product $product, array $outletDemands = [], string $generatedBy = 'SYSTEM', ?User $user = null): ?PurchaseSuggestion
    {
        // Avoid generating suggestions for inactive or discontinued products
        if ($product->status !== 'active') {
            return null;
        }

        // 1. Calculate Available Stock & Reserved Stock (Central Warehouse / System-wide)
        $whBatches = Batch::where('product_id', $product->id)
            ->where('is_active', true)
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', Carbon::now()->startOfDay())
            ->get();

        $physicalStock = 0;
        $reservedStock = 0;

        foreach ($whBatches as $batch) {
            $physicalStock += $batch->stock_qty;
            $locStocks = LocationStock::where('batch_id', $batch->id)->get();
            foreach ($locStocks as $ls) {
                $reservedStock += (int) $ls->reserved_qty;
            }
        }

        $availableStock = max(0, $physicalStock - $reservedStock);

        // Thresholds
        $minStockLevel = (int) ($product->min_stock_level ?? $product->shortbook_threshold ?? 10);
        $reorderLevel = (int) ($product->reorder_level ?? $minStockLevel);
        $targetStockLevel = (int) ($product->preferred_stock_level ?? $product->max_stock_level ?? 50);

        // Sum outlet demand requested qty
        $outletDemandQty = 0;
        $outletBreakdown = [];
        foreach ($outletDemands as $od) {
            $outletDemandQty += (int) $od['requested_qty'];
            $outletBreakdown[] = $od;
        }

        // Reorder Trigger Condition: Available stock is at or below threshold OR open outlet demand exists
        $stockBelowThreshold = ($availableStock <= $reorderLevel);

        if (!$stockBelowThreshold && $outletDemandQty <= 0) {
            // Stock is above threshold and no outlet demand -> Remove or mark resolved active suggestions
            $activeSuggestion = PurchaseSuggestion::where('product_id', $product->id)
                ->whereIn('status', ['SUGGESTED', 'MAPPING REQUIRED', 'ALREADY IN DRAFT PO'])
                ->first();

            if ($activeSuggestion && $availableStock > $reorderLevel) {
                // If stock was replenished above threshold, auto-resolve/dismiss or clear
                $activeSuggestion->update([
                    'current_stock' => $physicalStock,
                    'reserved_stock' => $reservedStock,
                    'available_stock' => $availableStock,
                ]);
            }
            return null;
        }

        // Required Reorder Quantity calculation (server-side authoritative)
        $shortfallForTarget = max(0, $targetStockLevel - $availableStock);
        $suggestedQty = max($shortfallForTarget, $outletDemandQty);

        if ($suggestedQty <= 0) {
            $suggestedQty = max(1, $reorderLevel);
        }

        // Supplier Mapping (Part 2: Explicit mapping or purchase history)
        $sp = SupplierProduct::with('supplier')
            ->where('product_id', $product->id)
            ->where('status', 'active')
            ->whereHas('supplier', function ($q) {
                $q->where('status', 'active');
            })
            ->orderBy('is_preferred', 'desc')
            ->first();

        $supplier = $sp ? $sp->supplier : null;
        if (!$supplier) {
            $hasPurchaseHistory = PurchaseItem::where('product_id', $product->id)
                ->whereHas('purchase.supplier', function ($q) {
                    $q->where('status', 'active');
                })->exists();

            if ($hasPurchaseHistory) {
                $supplier = $this->demandService->getEligibleSupplierForProduct($product->id);
            }
        }

        // Status Determination
        $status = 'SUGGESTED';
        if (!$supplier) {
            $status = 'MAPPING REQUIRED';
        }

        // Duplicate Safety: Check if an active Draft PO already exists covering this requirement
        $existingDraftPO = $this->findActiveDraftPOForProduct($product->id, $supplier ? $supplier->id : null);
        if ($existingDraftPO) {
            $status = 'ALREADY IN DRAFT PO';
        }

        // Determine Priority
        $priority = 'MEDIUM';
        if ($availableStock <= 0) {
            $priority = 'CRITICAL';
        } elseif ($availableStock <= (int) ($minStockLevel / 2)) {
            $priority = 'HIGH';
        }

        // Check if an active suggestion already exists (Duplicate Protection)
        $suggestion = PurchaseSuggestion::where('product_id', $product->id)
            ->whereIn('status', ['SUGGESTED', 'MAPPING REQUIRED', 'ALREADY IN DRAFT PO'])
            ->first();

        if ($suggestion) {
            // Update existing active suggestion record without losing historical context
            $suggestion->update([
                'supplier_id' => $supplier ? $supplier->id : $suggestion->supplier_id,
                'sku' => $product->product_code ?: (string) $product->id,
                'current_stock' => $physicalStock,
                'reserved_stock' => $reservedStock,
                'available_stock' => $availableStock,
                'min_stock_level' => $minStockLevel,
                'reorder_level' => $reorderLevel,
                'target_stock_level' => $targetStockLevel,
                'suggested_qty' => $suggestedQty,
                'status' => $status,
                'priority' => $priority,
                'outlet_demand_breakdown' => $outletBreakdown,
                'generated_by_type' => $generatedBy,
            ]);
        } else {
            // Create new suggestion record
            $suggNumber = 'SUGG-' . date('Ymd') . '-' . strtoupper(Str::random(5));
            $suggestion = PurchaseSuggestion::create([
                'suggestion_number' => $suggNumber,
                'product_id' => $product->id,
                'supplier_id' => $supplier ? $supplier->id : null,
                'outlet_id' => 1, // Central Warehouse
                'sku' => $product->product_code ?: (string) $product->id,
                'current_stock' => $physicalStock,
                'reserved_stock' => $reservedStock,
                'available_stock' => $availableStock,
                'min_stock_level' => $minStockLevel,
                'reorder_level' => $reorderLevel,
                'target_stock_level' => $targetStockLevel,
                'suggested_qty' => $suggestedQty,
                'status' => $status,
                'priority' => $priority,
                'outlet_demand_breakdown' => $outletBreakdown,
                'generated_by_type' => $generatedBy,
                'created_by' => $user ? $user->id : null,
            ]);

            log_activity(
                'Procurement Engine',
                'Suggestion Generated',
                "Generated purchase suggestion #{$suggestion->suggestion_number} for product '{$product->name}' (Suggested Qty: {$suggestedQty}).",
                1
            );
        }

        return $suggestion;
    }

    /**
     * Create Draft Purchase Orders per supplier from selected Purchase Suggestions.
     */
    public function createDraftPOsFromSuggestions(array $suggestionIds, ?User $user = null): array
    {
        $user = $user ?: Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            throw new \Exception("UNAUTHORIZED ACCESS: Only authorized Admin users can generate draft Purchase Orders.");
        }

        return DB::transaction(function () use ($suggestionIds, $user) {
            $suggestions = PurchaseSuggestion::with(['product', 'supplier'])
                ->whereIn('id', $suggestionIds)
                ->whereIn('status', ['SUGGESTED', 'MAPPING REQUIRED', 'ALREADY IN DRAFT PO'])
                ->lockForUpdate()
                ->get();

            if ($suggestions->isEmpty()) {
                throw new \Exception("No valid active suggestions found for Draft PO generation.");
            }

            // Validate that all selected suggestions have assigned, active suppliers
            foreach ($suggestions as $s) {
                if (!$s->supplier_id) {
                    throw new \Exception("SUPPLIER MAPPING REQUIRED: Product '{$s->product->name}' (Suggestion #{$s->suggestion_number}) has no assigned supplier.");
                }

                $supp = Supplier::find($s->supplier_id);
                if (!$supp || $supp->status !== 'active') {
                    throw new \Exception("INACTIVE SUPPLIER: Assigned supplier for product '{$s->product->name}' is inactive or invalid.");
                }
            }

            // Group suggestions by supplier
            $groupedBySupplier = $suggestions->groupBy('supplier_id');
            $createdPurchases = [];

            foreach ($groupedBySupplier as $supplierId => $items) {
                $supplier = Supplier::findOrFail($supplierId);
                $purNo = 'PO-SUPP-' . strtoupper(Str::random(6));
                $totalAmt = 0;

                // Create Draft Purchase Order (Purchases = 0, Payables = 0, Stock = 0 at this stage)
                $purchase = Purchase::create([
                    'purchase_no' => $purNo,
                    'invoice_no' => 'DRAFT-INV-' . strtoupper(Str::random(4)),
                    'invoice_date' => date('Y-m-d'),
                    'outlet_id' => 1, // Central Warehouse
                    'supplier_id' => $supplierId,
                    'total_amount' => 0.00,
                    'status' => 'Pending', // Existing Draft PO status
                    'created_by' => $user ? $user->id : 1,
                ]);

                foreach ($items as $sugg) {
                    $product = $sugg->product;
                    $unitPrice = $product ? ($product->purchase_rate ?? 50) : 50;
                    $mrp = $product ? ($product->mrp ?? 100) : 100;
                    $itemTotal = $sugg->suggested_qty * $unitPrice;
                    $totalAmt += $itemTotal;

                    PurchaseItem::create([
                        'purchase_id' => $purchase->id,
                        'product_id' => $sugg->product_id,
                        'batch_no' => 'PENDING-SUPPLIER-BATCH',
                        'expiry_date' => date('Y-m-d', strtotime('+2 years')),
                        'quantity' => $sugg->suggested_qty,
                        'purchase_rate' => $unitPrice,
                        'unit_price' => $unitPrice,
                        'mrp' => $mrp,
                        'total_amount' => $itemTotal,
                    ]);

                    // Update suggestion to DRAFT PO CREATED and link resulting purchase_id
                    $sugg->update([
                        'status' => 'DRAFT PO CREATED',
                        'purchase_id' => $purchase->id,
                    ]);

                    log_activity(
                        'Procurement Engine',
                        'Suggestion Linked to PO',
                        "Linked Suggestion #{$sugg->suggestion_number} to Draft PO #{$purchase->purchase_no}.",
                        1
                    );
                }

                $purchase->update(['total_amount' => $totalAmt]);
                $createdPurchases[] = $purchase;

                log_activity(
                    'Procurement Engine',
                    'Draft PO Generated',
                    "Generated Draft PO #{$purchase->purchase_no} for Supplier '{$supplier->name}' from " . count($items) . " suggestions. Total: ₹{$totalAmt}.",
                    1
                );
            }

            return $createdPurchases;
        });
    }

    /**
     * Dismiss / Ignore a Purchase Suggestion with audit trail.
     */
    public function dismissSuggestion(int $suggestionId, string $reason, ?User $user = null): PurchaseSuggestion
    {
        $user = $user ?: Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            throw new \Exception("UNAUTHORIZED ACCESS: Only authorized Admin users can dismiss suggestions.");
        }

        if (empty(trim($reason))) {
            throw new \Exception("DISMISSAL REASON REQUIRED: Please provide a reason for dismissing this suggestion.");
        }

        $suggestion = PurchaseSuggestion::findOrFail($suggestionId);

        $suggestion->update([
            'status' => 'DISMISSED',
            'dismissed_by' => $user ? $user->id : 1,
            'dismissed_at' => Carbon::now(),
            'dismiss_reason' => trim($reason),
        ]);

        log_activity(
            'Procurement Engine',
            'Suggestion Dismissed',
            "Suggestion #{$suggestion->suggestion_number} for product '{$suggestion->product->name}' was dismissed by " . ($user ? $user->name : 'System') . ". Reason: {$reason}",
            1
        );

        return $suggestion;
    }

    /**
     * Update Supplier Mapping for a Suggestion.
     */
    public function assignSupplier(int $suggestionId, int $supplierId, ?User $user = null): PurchaseSuggestion
    {
        $user = $user ?: Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            throw new \Exception("UNAUTHORIZED ACCESS: Only authorized Admin users can update supplier mapping.");
        }

        $supplier = Supplier::findOrFail($supplierId);
        if ($supplier->status !== 'active') {
            throw new \Exception("INACTIVE SUPPLIER: Cannot assign an inactive supplier.");
        }

        $suggestion = PurchaseSuggestion::findOrFail($suggestionId);

        // Also update or create SupplierProduct mapping for future runs
        SupplierProduct::updateOrCreate(
            ['supplier_id' => $supplierId, 'product_id' => $suggestion->product_id],
            ['purchase_rate' => $suggestion->product->purchase_rate ?? 50, 'is_preferred' => true, 'status' => 'active']
        );

        $suggestion->update([
            'supplier_id' => $supplierId,
            'status' => ($suggestion->status === 'MAPPING REQUIRED') ? 'SUGGESTED' : $suggestion->status,
        ]);

        log_activity(
            'Procurement Engine',
            'Supplier Mapping Updated',
            "Assigned supplier '{$supplier->name}' to suggestion #{$suggestion->suggestion_number} for product '{$suggestion->product->name}'.",
            1
        );

        return $suggestion;
    }

    /**
     * Helper to group open outlet demands by product ID.
     */
    protected function getOpenOutletDemandsByProduct(): array
    {
        $pendingPOs = PurchaseOrder::with(['items.product', 'outlet'])
            ->whereIn('status', ['SENT', 'APPROVED', 'PROCESSING'])
            ->get();

        $demands = [];
        foreach ($pendingPOs as $po) {
            foreach ($po->items as $item) {
                $pId = $item->product_id;
                if (!isset($demands[$pId])) {
                    $demands[$pId] = [];
                }

                $demands[$pId][] = [
                    'po_id' => $po->id,
                    'po_number' => $po->order_number,
                    'outlet_id' => $po->outlet_id,
                    'outlet_name' => $po->outlet_name_snapshot,
                    'requested_qty' => $item->order_qty,
                ];
            }
        }

        return $demands;
    }

    /**
     * Helper to check if an active draft PO exists for a product.
     */
    protected function findActiveDraftPOForProduct(int $productId, ?int $supplierId = null): bool
    {
        $hasPendingPurchase = Purchase::where('status', 'Pending')
            ->whereHas('items', function ($q) use ($productId) {
                $q->where('product_id', $productId);
            })->exists();

        if ($hasPendingPurchase) {
            return true;
        }

        $hasDraftProcurement = \App\Models\CentralProcurementItem::where('product_id', $productId)
            ->whereIn('status', ['DRAFT_PO', 'APPROVED'])
            ->exists();

        return $hasDraftProcurement;
    }
}
