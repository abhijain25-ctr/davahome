<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Setting;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OutletPurchaseOrderController extends Controller
{
    /**
     * Pharmacist Purchase Order Requisition Workspace.
     * GET /outlet/purchase-orders
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $outlet = $user && $user->outlet_id ? \App\Models\Outlet::find($user->outlet_id) : null;
        $storeName = $outlet ? $outlet->store_name : Setting::get('store_name', 'DAVAHOME Central');
        $storeCode = $outlet ? $outlet->store_code : Setting::get('store_code', 'DAV-001');
        $storeState = $outlet ? $outlet->state : Setting::get('store_state', 'Rajasthan');
        $storeGstin = $outlet ? $outlet->gstin : Setting::get('gstin', '08AALCV4046K1ZV');

        $outletId = $user->outlet_id ?: 1;

        // Fetch active DRAFT ONLY if draft_id is explicitly specified
        $draftId = $request->input('draft_id');
        $activeDraft = null;
        if ($draftId) {
            $activeDraft = PurchaseOrder::with('items')
                ->where('outlet_id', $outletId)
                ->where('id', $draftId)
                ->where('status', 'DRAFT')
                ->first();
        }

        if ($activeDraft && $activeDraft->items->count() === 0) {
            $activeDraft = null;
        }

        // Build product list with available warehouse stock
        $now = Carbon::now()->startOfDay();
        $query = Product::with(['company', 'batches' => function ($bq) use ($now) {
            $bq->whereDate('expiry_date', '>=', $now)->where('stock_qty', '>', 0);
        }])->withSum(['batches as warehouse_stock' => function ($bq) use ($now) {
            $bq->whereDate('expiry_date', '>=', $now)->where('stock_qty', '>', 0);
        }], 'stock_qty');

        // Apply Warehouse Stock Availability Filter (>0 stock unless include_all requested)
        if (!$request->filled('include_all')) {
            $query->whereHas('batches', function ($bq) use ($now) {
                $bq->whereDate('expiry_date', '>=', $now)->where('stock_qty', '>', 0);
            });
        }

        // Live Search (Name, Code, Composition, Barcode, HSN)
        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('product_code', 'like', "%{$s}%")
                  ->orWhere('composition', 'like', "%{$s}%")
                  ->orWhere('barcode', 'like', "%{$s}%")
                  ->orWhere('hsn_code', 'like', "%{$s}%");
            });
        }

        // Sort Options
        $sortBy = $request->input('sort', 'name_asc');
        if ($sortBy === 'code') {
            $query->orderBy('product_code', 'asc');
        } elseif ($sortBy === 'stock_low') {
            $query->orderBy('warehouse_stock', 'asc');
        } elseif ($sortBy === 'stock_high') {
            $query->orderBy('warehouse_stock', 'desc');
        } else {
            $query->orderBy('name', 'asc');
        }

        $products = $query->paginate(25);

        // Map draft quantities by product_id
        $draftQtyMap = [];
        if ($activeDraft) {
            foreach ($activeDraft->items as $dItem) {
                $draftQtyMap[$dItem->product_id] = $dItem->order_qty;
            }
        }

        // Handle AJAX JSON requests for live search without full page reload
        if ($request->ajax() || $request->wantsJson() || $request->input('json') == 1) {
            $rowsHtml = view('modules.purchase_orders.partials.product_table_rows', compact('products', 'draftQtyMap'))->render();
            $paginationHtml = $products->withQueryString()->links()->render();

            return response()->json([
                'success' => true,
                'rows_html' => $rowsHtml,
                'pagination_html' => $paginationHtml,
                'first_item' => $products->firstItem() ?? 0,
                'last_item' => $products->lastItem() ?? 0,
                'total' => $products->total(),
            ]);
        }

        return view('modules.purchase_orders.index', compact(
            'storeName',
            'storeCode',
            'storeState',
            'storeGstin',
            'products',
            'activeDraft',
            'draftQtyMap'
        ));
    }

    /**
     * Save / Update Persistent Draft Requisition.
     * POST /outlet/purchase-orders/draft
     */
    public function saveDraft(Request $request)
    {
        $request->validate([
            'items' => 'nullable|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.order_qty' => 'required|integer|min:0',
        ]);

        $inputItems = $request->input('items', []);

        // VALIDATION: Reject empty order attempts (no products selected or all qty <= 0)
        $validInputItems = array_filter($inputItems, function ($item) {
            return isset($item['order_qty']) && (int) $item['order_qty'] > 0;
        });

        if (empty($validInputItems)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select at least one product with Order Quantity > 0 before saving the draft.'
            ], 422);
        }

        try {
            return DB::transaction(function () use ($request, $inputItems) {
                $user = Auth::user();
                $outlet = $user && $user->outlet_id ? \App\Models\Outlet::find($user->outlet_id) : null;
                $storeName = $outlet ? $outlet->store_name : Setting::get('store_name', 'DAVAHOME Central');
                $storeCode = $outlet ? $outlet->store_code : Setting::get('store_code', 'DAV-001');
                $storeState = $outlet ? $outlet->state : Setting::get('store_state', 'Rajasthan');
                $storeGstin = $outlet ? $outlet->gstin : Setting::get('gstin', '08AALCV4046K1ZV');

                $outletId = $user->outlet_id ?: 1;
                $orderId = $request->input('order_id');

                $order = null;
                if ($orderId) {
                    $order = PurchaseOrder::where('outlet_id', $outletId)
                        ->where('id', $orderId)
                        ->where('status', 'DRAFT')
                        ->first();
                }

                if (!$order) {
                    $order = PurchaseOrder::create([
                        'order_number' => PurchaseOrder::generateNextOrderNumber(),
                        'outlet_id' => $outletId,
                        'outlet_name_snapshot' => $storeName,
                        'outlet_code_snapshot' => $storeCode,
                        'outlet_state_snapshot' => $storeState,
                        'outlet_gstin_snapshot' => $storeGstin,
                        'created_by' => $user->id,
                        'created_by_name' => $user->name,
                        'status' => 'DRAFT',
                    ]);
                }

                $existingItemsMap = $order->items->keyBy('product_id');

                $totalQty = 0;
                $totalMrp = 0;
                $totalDiscount = 0;
                $validItemsCount = 0;

                $now = Carbon::now()->startOfDay();

                foreach ($inputItems as $itemInput) {
                    $productId = (int) $itemInput['product_id'];
                    $qty = (int) ($itemInput['order_qty'] ?? 0);

                    if ($qty <= 0) {
                        if ($existingItemsMap->has($productId)) {
                            $existingItemsMap[$productId]->delete();
                        }
                        continue;
                    }

                    $product = Product::with('batches')->find($productId);
                    if (!$product) continue;

                    // Real-time stock recheck in database
                    $currentWhStock = (int) Batch::where('product_id', $productId)
                        ->whereDate('expiry_date', '>=', $now)
                        ->where('stock_qty', '>', 0)
                        ->sum('stock_qty');

                    // Clamp to max available warehouse stock
                    if ($qty > $currentWhStock) {
                        $qty = $currentWhStock;
                    }

                    if ($qty <= 0) {
                        if ($existingItemsMap->has($productId)) {
                            $existingItemsMap[$productId]->delete();
                        }
                        continue;
                    }

                    // Get MRP and Discount Price
                    $latestBatch = $product->batches->where('stock_qty', '>', 0)->first() ?? $product->batches->first();
                    $packMrp = (float) ($latestBatch->mrp ?? $product->mrp ?? 0);
                    $packDPrice = (float) ($latestBatch->selling_price ?? $product->mrp ?? 0);

                    $lineMrpTotal = $packMrp * $qty;
                    $lineDPriceTotal = $packDPrice * $qty;
                    $lineDiscount = max(0, $lineMrpTotal - $lineDPriceTotal);

                    if ($existingItemsMap->has($productId)) {
                        $existingItem = $existingItemsMap[$productId];
                        $existingItem->update([
                            'order_qty' => $qty,
                            'mrp_snapshot' => $packMrp,
                            'discount_price_snapshot' => $packDPrice,
                        ]);
                    } else {
                        PurchaseOrderItem::create([
                            'purchase_order_id' => $order->id,
                            'product_id' => $product->id,
                            'product_code' => $product->product_code ?? "DAV-{$product->id}",
                            'product_name_snapshot' => $product->name,
                            'salt_composition_snapshot' => $product->composition ?? 'Generic Salt',
                            'pack_size_snapshot' => $product->pack_size ?? '10 Tablet',
                            'order_qty' => $qty,
                            'mrp_snapshot' => $packMrp,
                            'discount_price_snapshot' => $packDPrice,
                        ]);
                    }

                    $validItemsCount++;
                    $totalQty += $qty;
                    $totalMrp += $lineMrpTotal;
                    $totalDiscount += $lineDiscount;
                }

                $order->update([
                    'total_items' => $validItemsCount,
                    'total_qty' => $totalQty,
                    'total_mrp_amount' => $totalMrp,
                    'total_discount_amount' => $totalDiscount,
                    'notes' => $request->input('notes', $order->notes),
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Purchase Order draft saved successfully.',
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'total_items' => $validItemsCount,
                    'total_qty' => $totalQty,
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('Save PO Draft error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to save draft: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Pharmacist My Purchase Order Drafts Directory.
     * GET /outlet/purchase-orders/drafts
     */
    public function myDrafts(Request $request)
    {
        $user = Auth::user();
        $outletId = $user->outlet_id ?: 1;
        $query = PurchaseOrder::with(['items'])
            ->where('outlet_id', $outletId)
            ->where('status', 'DRAFT')
            ->latest();

        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('order_number', 'like', "%{$s}%")
                  ->orWhereHas('items', function ($iq) use ($s) {
                      $iq->where('product_name_snapshot', 'like', "%{$s}%");
                  });
            });
        }

        $drafts = $query->paginate(15);

        return view('modules.purchase_orders.my_drafts', compact('drafts'));
    }

    /**
     * Delete / Remove Saved Draft.
     * POST /outlet/purchase-orders/drafts/{id}/delete
     */
    public function deleteDraft(Request $request, $id)
    {
        $user = Auth::user();
        $outletId = $user->outlet_id ?: 1;
        $draft = PurchaseOrder::where('outlet_id', $outletId)
            ->where('id', $id)
            ->where('status', 'DRAFT')
            ->first();

        if ($draft) {
            $draft->delete();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Draft deleted successfully.']);
            }
            return back()->with('success', "Draft {$draft->order_number} deleted successfully.");
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => 'Draft not found.'], 404);
        }
        return back()->with('error', 'Draft not found.');
    }

    /**
     * Submit Requisition Order to Admin.
     * POST /outlet/purchase-orders/send
     */
    public function sendOrder(Request $request)
    {
        try {
            return DB::transaction(function () use ($request) {
                $user = Auth::user();
                $outletId = $user->outlet_id ?: 1;
                $orderId = $request->input('order_id');

                $order = null;
                if ($orderId) {
                    $order = PurchaseOrder::with('items')->where('outlet_id', $outletId)->find($orderId);
                } else {
                    $order = PurchaseOrder::with('items')
                        ->where('outlet_id', $outletId)
                        ->where('status', 'DRAFT')
                        ->first();
                }

                if (!$order) {
                    throw new \Exception('No active requisition draft found to submit.');
                }

                // If items passed in payload, save draft first inside transaction
                if ($request->has('items') && is_array($request->input('items'))) {
                    $inputItems = $request->input('items', []);
                    $existingItemsMap = $order->items->keyBy('product_id');

                    $now = Carbon::now()->startOfDay();
                    $validItemsCount = 0;
                    $totalQty = 0;
                    $totalMrp = 0;
                    $totalDiscount = 0;

                    foreach ($inputItems as $itemInput) {
                        $productId = (int) $itemInput['product_id'];
                        $qty = (int) ($itemInput['order_qty'] ?? 0);

                        if ($qty <= 0) {
                            if ($existingItemsMap->has($productId)) {
                                $existingItemsMap[$productId]->delete();
                            }
                            continue;
                        }

                        $product = Product::with('batches')->find($productId);
                        if (!$product) continue;

                        $latestBatch = $product->batches->where('stock_qty', '>', 0)->first() ?? $product->batches->first();
                        $packMrp = (float) ($latestBatch->mrp ?? $product->mrp ?? 0);
                        $packDPrice = (float) ($latestBatch->selling_price ?? $product->mrp ?? 0);

                        $lineMrpTotal = $packMrp * $qty;
                        $lineDPriceTotal = $packDPrice * $qty;
                        $lineDiscount = max(0, $lineMrpTotal - $lineDPriceTotal);

                        if ($existingItemsMap->has($productId)) {
                            $existingItem = $existingItemsMap[$productId];
                            $existingItem->update([
                                'order_qty' => $qty,
                                'mrp_snapshot' => $packMrp,
                                'discount_price_snapshot' => $packDPrice,
                            ]);
                        } else {
                            PurchaseOrderItem::create([
                                'purchase_order_id' => $order->id,
                                'product_id' => $product->id,
                                'product_code' => $product->product_code ?? "DAV-{$product->id}",
                                'product_name_snapshot' => $product->name,
                                'salt_composition_snapshot' => $product->composition ?? 'Generic Salt',
                                'pack_size_snapshot' => $product->pack_size ?? '10 Tablet',
                                'order_qty' => $qty,
                                'mrp_snapshot' => $packMrp,
                                'discount_price_snapshot' => $packDPrice,
                            ]);
                        }

                        $validItemsCount++;
                        $totalQty += $qty;
                        $totalMrp += $lineMrpTotal;
                        $totalDiscount += $lineDiscount;
                    }

                    $order->update([
                        'total_items' => $validItemsCount,
                        'total_qty' => $totalQty,
                        'total_mrp_amount' => $totalMrp,
                        'total_discount_amount' => $totalDiscount,
                    ]);

                    $order->load('items');
                }

                if ($order->items->count() === 0) {
                    throw new \Exception('Please select at least one product with Order Qty > 0 before sending the order.');
                }

                // CRITICAL REAL-TIME STOCK RE-CHECK IN DATABASE AT SUBMIT TIME
                $now = Carbon::now()->startOfDay();
                foreach ($order->items as $item) {
                    $currentWhStock = (int) Batch::where('product_id', $item->product_id)
                        ->whereDate('expiry_date', '>=', $now)
                        ->where('stock_qty', '>', 0)
                        ->sum('stock_qty');

                    if ($item->order_qty > $currentWhStock) {
                        throw new \Exception("Stock changed before submission. Product '{$item->product_name_snapshot}' currently has only {$currentWhStock} units available in Central Warehouse (requested: {$item->order_qty}). Please reduce quantity.");
                    }
                }

                // Ensure unique order number
                if (empty($order->order_number) || str_contains($order->order_number, 'DRAFT')) {
                    $order->order_number = PurchaseOrder::generateNextOrderNumber();
                }

                // Update order to SENT (Warehouse stock is NOT reduced on submit)
                $order->update([
                    'status' => 'SENT',
                    'sent_at' => Carbon::now(),
                ]);

                log_activity('Purchase Order', 'Requisition Sent', "Outlet {$order->outlet_name_snapshot} submitted Purchase Order {$order->order_number} ({$order->total_items} items, {$order->total_qty} units).");

                return response()->json([
                    'success' => true,
                    'message' => "Purchase Order {$order->order_number} submitted to Central Warehouse successfully!",
                    'order_number' => $order->order_number,
                    'order_id' => $order->id,
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Clear / Delete Active Draft.
     * POST /outlet/purchase-orders/clear-draft
     */
    public function clearDraft(Request $request)
    {
        $user = Auth::user();
        $outletId = $user->outlet_id ?: 1;
        $draft = PurchaseOrder::where('outlet_id', $outletId)->where('status', 'DRAFT')->first();
        if ($draft) {
            $draft->delete();
        }
        return response()->json([
            'success' => true,
            'message' => 'Requisition draft cleared.',
        ]);
    }

    /**
     * Pharmacist My Purchase Orders History Panel.
     * GET /outlet/my-purchase-orders
     */
    public function myOrders(Request $request)
    {
        $user = Auth::user();
        $outletId = $user->outlet_id ?: 1;
        $query = PurchaseOrder::with(['items.product', 'transfers'])
            ->where('outlet_id', $outletId)
            ->latest();

        if ($request->filled('status') && $request->input('status') !== 'All') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where('order_number', 'like', "%{$s}%");
        }

        $orders = $query->paginate(15);

        return view('modules.purchase_orders.my_orders', compact('orders'));
    }

    /**
     * Admin Purchase Order Management Directory.
     * GET /admin/purchase-orders
     */
    public function adminIndex(Request $request)
    {
        $query = PurchaseOrder::with(['items', 'creator', 'outlet'])->where('status', '!=', 'DRAFT')->latest();

        if ($request->filled('status') && $request->input('status') !== 'All') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('order_number', 'like', "%{$s}%")
                  ->orWhere('outlet_name_snapshot', 'like', "%{$s}%")
                  ->orWhere('created_by_name', 'like', "%{$s}%");
            });
        }

        $orders = $query->paginate(20);

        return view('modules.purchase_orders.admin_index', compact('orders'));
    }

    /**
     * View Purchase Order Detail Document.
     * GET /purchase-orders/{id}
     */
    public function show($id)
    {
        $order = PurchaseOrder::with(['items.product.batches', 'transfers.items', 'creator'])->findOrFail($id);
        
        // Outlet Isolation Security Check
        $user = Auth::user();
        $userOutletId = $user->outlet_id ?: 1;
        if (!$user->isAdmin() && (int)$order->outlet_id !== (int)$userOutletId) {
            abort(403, 'Unauthorized access to outlet purchase order.');
        }

        return view('modules.purchase_orders.show', compact('order'));
    }

    /**
     * Admin Action: Approve Order.
     * POST /purchase-orders/{id}/approve
     */
    public function approve($id)
    {
        $order = PurchaseOrder::findOrFail($id);
        $order->update([
            'status' => 'APPROVED',
            'approved_at' => Carbon::now(),
        ]);

        log_activity('Purchase Order', 'Requisition Approved', "Admin approved Purchase Order {$order->order_number}.");

        return back()->with('success', "Purchase Order {$order->order_number} approved successfully!");
    }

    /**
     * Admin Action: Reject Order.
     * POST /purchase-orders/{id}/reject
     */
    public function reject(Request $request, $id)
    {
        $order = PurchaseOrder::findOrFail($id);
        $order->update([
            'status' => 'REJECTED',
            'notes' => $request->input('reason', 'Rejected by Admin'),
        ]);

        log_activity('Purchase Order', 'Requisition Rejected', "Admin rejected Purchase Order {$order->order_number}.");

        return back()->with('info', "Purchase Order {$order->order_number} marked as REJECTED.");
    }

    /**
     * Admin Action: Fulfill Order & Create Stock Transfer.
     * POST /purchase-orders/{id}/fulfill
     */
    public function fulfill(Request $request, $id)
    {
        try {
            return DB::transaction(function () use ($request, $id) {
                $order = PurchaseOrder::with('items.product.batches')->findOrFail($id);

                if (in_array($order->status, ['DISPATCHED', 'COMPLETED', 'CANCELLED'])) {
                    throw new \Exception("Purchase Order {$order->order_number} has already been dispatched/fulfilled.");
                }

                $transfer = StockTransfer::create([
                    'transfer_number' => StockTransfer::generateNextTransferNumber(),
                    'purchase_order_id' => $order->id,
                    'source_location' => 'Central Warehouse',
                    'destination_outlet_id' => $order->outlet_id,
                    'destination_outlet_name' => $order->outlet_name_snapshot,
                    'status' => 'DISPATCHED',
                    'dispatched_by' => Auth::id(),
                    'dispatched_at' => Carbon::now(),
                ]);

                $now = Carbon::now()->startOfDay();

                foreach ($order->items as $item) {
                    $requestedQty = $item->order_qty;
                    if ($requestedQty <= 0) continue;

                    // Deduct from Central Warehouse batches (FIFO by expiry)
                    $batches = Batch::where('product_id', $item->product_id)
                        ->whereDate('expiry_date', '>=', $now)
                        ->where('stock_qty', '>', 0)
                        ->orderBy('expiry_date', 'asc')
                        ->lockForUpdate()
                        ->get();

                    $remainingToFulfill = $requestedQty;

                    foreach ($batches as $batch) {
                        if ($remainingToFulfill <= 0) break;

                        $whStock = $batch->getStockForOutlet(1);
                        if ($whStock <= 0) continue;

                        $deductQty = min($whStock, $remainingToFulfill);
                        $batch->decrementLocationStock(1, $deductQty);
                        $remainingToFulfill -= $deductQty;

                        StockTransferItem::create([
                            'stock_transfer_id' => $transfer->id,
                            'product_id' => $item->product_id,
                            'batch_id' => $batch->id,
                            'batch_no' => $batch->batch_no,
                            'expiry_date' => $batch->expiry_date,
                            'transfer_qty' => $deductQty,
                            'received_qty' => 0,
                            'pending_qty' => $deductQty,
                        ]);
                    }
                }

                $order->update([
                    'status' => 'DISPATCHED',
                    'dispatched_at' => Carbon::now(),
                ]);

                log_activity('Stock Transfer', 'Order Fulfilled', "Created Stock Transfer {$transfer->transfer_number} for PO {$order->order_number}. Central Warehouse stock decremented.");

                return back()->with('success', "Stock Transfer {$transfer->transfer_number} created! Central Warehouse stock decremented and order dispatched.");
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Outlet Action: Confirm Receipt of Dispatched Transfer.
     * POST /purchase-orders/{id}/receive
     */
    public function receiveStock($id)
    {
        try {
            return DB::transaction(function () use ($id) {
                $order = PurchaseOrder::with('transfers.items')->findOrFail($id);

                $user = Auth::user();
                if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
                    $userOutletId = (int) ($user->outlet_id ?? 1);
                    if ($order->outlet_id && (int) $order->outlet_id !== $userOutletId) {
                        abort(403, "Unauthorized: Purchase Order {$order->order_number} belongs to a different outlet.");
                    }
                }

                if ($order->status === 'COMPLETED') {
                    throw new \Exception("Purchase Order {$order->order_number} is already completed.");
                }

                $order->update([
                    'status' => 'COMPLETED',
                    'completed_at' => Carbon::now(),
                ]);

                foreach ($order->transfers as $transfer) {
                    $transfer->update([
                        'status' => 'COMPLETED',
                        'received_by' => Auth::id(),
                        'received_at' => Carbon::now(),
                    ]);

                    foreach ($transfer->items as $tItem) {
                        $origBatch = Batch::find($tItem->batch_id);
                        $mrp = $origBatch ? $origBatch->mrp : 100;
                        $purRate = $origBatch ? $origBatch->purchase_rate : 70;
                        $sellingPrice = $origBatch ? $origBatch->selling_price : 90;

                        $destBatch = Batch::where('product_id', $tItem->product_id)
                            ->where('batch_no', $tItem->batch_no)
                            ->first();

                        if ($destBatch) {
                            $destBatch->incrementLocationStock($order->outlet_id, $tItem->transfer_qty);
                            if ($tItem->expiry_date) {
                                $destBatch->update(['expiry_date' => $tItem->expiry_date]);
                            }
                        } else {
                            $destBatch = Batch::create([
                                'product_id' => $tItem->product_id,
                                'batch_no' => $tItem->batch_no,
                                'expiry_date' => $tItem->expiry_date ?: '2028-12-31',
                                'purchase_rate' => $purRate,
                                'mrp' => $mrp,
                                'selling_price' => $sellingPrice,
                                'stock_qty' => 0,
                                'status' => 'active',
                                'is_active' => true,
                                'created_by' => Auth::id(),
                            ]);
                            $destBatch->incrementLocationStock($order->outlet_id, $tItem->transfer_qty);
                        }

                        \App\Services\ShortbookService::recalculate($tItem->product_id, 'Stock Transfer Received');
                    }
                }

                log_activity('Purchase Order', 'Stock Received', "Outlet confirmed receipt of PO {$order->order_number}.");

                return back()->with('success', "Stock receipt confirmed! Purchase Order {$order->order_number} marked COMPLETED.");
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Print Clean Requisition Document (Not a Tax Invoice).
     * GET /purchase-orders/{id}/print
     */
    public function printOrder($id)
    {
        $order = PurchaseOrder::with(['items.product', 'creator', 'transfers'])->findOrFail($id);
        return view('modules.purchase_orders.print', compact('order'));
    }

    /**
     * Export Purchase Order to Excel/CSV.
     * GET /purchase-orders/{id}/export
     */
    public function exportExcel($id)
    {
        $order = PurchaseOrder::with('items.product')->findOrFail($id);

        $filename = "Purchase_Order_{$order->order_number}_" . date('Ymd_His') . ".csv";

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($order) {
            $file = fopen('php://output', 'w');
            
            // CSV Header Metadata
            fputcsv($file, ["DAVAHOME OUTLET PURCHASE ORDER REQUISITION"]);
            fputcsv($file, ["Order Number", $order->order_number, "Status", $order->status]);
            fputcsv($file, ["Outlet", $order->outlet_name_snapshot, "GSTIN", $order->outlet_gstin_snapshot]);
            fputcsv($file, ["Date", $order->created_at->format('d-m-Y H:i A'), "Requested By", $order->created_by_name]);
            fputcsv($file, []);

            // Column Titles
            fputcsv($file, ['Sr No', 'Product Code', 'Product Name', 'Salt Composition', 'Pack Size', 'Order Qty', 'MRP (INR)', 'D.Price (INR)', 'Total Amount (INR)']);

            foreach ($order->items as $index => $item) {
                $mrp = (float) $item->mrp_snapshot;
                $dprice = (float) $item->discount_price_snapshot;
                $qty = (int) $item->order_qty;
                $lineTotal = $dprice * $qty;

                fputcsv($file, [
                    $index + 1,
                    $item->product_code,
                    $item->product_name_snapshot,
                    $item->salt_composition_snapshot,
                    $item->pack_size_snapshot,
                    $qty,
                    number_format($mrp, 2, '.', ''),
                    number_format($dprice, 2, '.', ''),
                    number_format($lineTotal, 2, '.', '')
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['', '', '', '', 'Total Items', $order->total_items, 'Total Qty', $order->total_qty, 'Net Amount', number_format($order->total_discount_amount, 2, '.', '')]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
