<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Product;
use App\Models\Batch;
use App\Models\Supplier;
use App\Models\CashbookEntry;
use App\Models\LocationStock;
use App\Services\ShortbookService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class PurchaseController extends Controller
{
    public static function generateNextPurchaseNumber()
    {
        $todayStr = Carbon::now('Asia/Kolkata')->format('Ymd');
        $prefix = 'PUR-' . $todayStr . '-';

        $latestToday = Purchase::where('purchase_no', 'LIKE', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($latestToday && preg_match('/-(\d{4})$/', $latestToday->purchase_no, $matches)) {
            $seq = (int) $matches[1] + 1;
        } else {
            $maxId = Purchase::max('id') ?: 0;
            $seq = $maxId + 1;
        }

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function index(Request $request)
    {
        $suppliers = Supplier::where('status', 'active')->orderBy('name')->get();
        $products = Product::where('status', 'active')->orderBy('name')->get();
        $purchaseNo = self::generateNextPurchaseNumber();
        $currentDate = Carbon::now('Asia/Kolkata')->format('Y-m-d');

        return view('modules.purchase.index', compact('suppliers', 'products', 'purchaseNo', 'currentDate'));
    }

    public function create()
    {
        return $this->index(request());
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $userOutletId = $user ? ($user->outlet_id ?: 1) : 1;
        $userOutlet = \App\Models\Outlet::find($userOutletId);
        if ($userOutlet && !$userOutlet->canPerformExternalProcurement()) {
            return response()->json([
                'success' => false,
                'message' => 'External supplier procurement is strictly prohibited for mandatory procurement franchise outlets. Please submit an internal indent to the Central Warehouse.',
            ], 403);
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'invoice_no' => 'required|string|max:100',
            'invoice_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_no' => 'required|string|max:100',
            'items.*.expiry_date' => 'required|date',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.purchase_rate' => 'required|numeric|min:0',
            'items.*.mrp' => 'required|numeric|min:0',
        ]);

        return DB::transaction(function () use ($request) {
            $user = Auth::user();
            $status = $request->input('status', 'POSTED') === 'DRAFT' ? 'DRAFT' : 'POSTED';
            $receivingLocation = $request->input('receiving_location', 'Central Warehouse');
            $receivingOutletId = 1; // Central Warehouse ID

            $supplier = Supplier::findOrFail($request->input('supplier_id'));
            $rawItems = $request->input('items', []);

            $totalPreTaxBase = 0;
            $processedItems = [];

            foreach ($rawItems as $inputItem) {
                $product = Product::findOrFail($inputItem['product_id']);
                $qty = (int) $inputItem['quantity'];
                $freeQty = (int) ($inputItem['free_qty'] ?? 0);
                $pRate = (float) $inputItem['purchase_rate'];
                $mrp = (float) $inputItem['mrp'];
                $gstRate = (float) ($inputItem['gst_rate'] ?? $product->gst_rate ?? 12.00);

                $lineBase = $pRate * $qty;
                $totalPreTaxBase += $lineBase;

                $rack = $inputItem['rack'] ?? null;
                $shelf = $inputItem['shelf'] ?? null;
                $bin = $inputItem['bin'] ?? null;

                $processedItems[] = [
                    'product_id' => $product->id,
                    'product' => $product,
                    'batch_no' => trim($inputItem['batch_no']),
                    'expiry_date' => $inputItem['expiry_date'],
                    'quantity' => $qty,
                    'free_qty' => $freeQty,
                    'purchase_rate' => $pRate,
                    'ptr' => $pRate,
                    'mrp' => $mrp,
                    'gst_rate' => $gstRate,
                    'line_base' => $lineBase,
                    'rack' => $rack,
                    'shelf' => $shelf,
                    'bin' => $bin,
                ];
            }

            $discountPercent = (float) $request->input('discount_percent', 0);
            $discountAmount = ($totalPreTaxBase * $discountPercent) / 100;
            $taxableAmount = max(0, $totalPreTaxBase - $discountAmount);

            $supplierState = trim($supplier->state ?? 'Delhi');
            $storeState = trim(\App\Models\Setting::get('store_state', 'Rajasthan'));
            $isInterState = (strcasecmp($supplierState, $storeState) !== 0);

            $totalGst = 0;
            $totalCgst = 0;
            $totalSgst = 0;
            $totalIgst = 0;

            foreach ($processedItems as &$pItem) {
                $ratio = $totalPreTaxBase > 0 ? ($pItem['line_base'] / $totalPreTaxBase) : 0;
                $lineTaxable = $taxableAmount * $ratio;
                $lineGst = ($lineTaxable * $pItem['gst_rate']) / 100;

                $pItem['gst_amount'] = $lineGst;
                $pItem['total_amount'] = $lineTaxable + $lineGst;

                $totalGst += $lineGst;

                if ($isInterState) {
                    $pItem['igst_amount'] = $lineGst;
                    $pItem['cgst_amount'] = 0;
                    $pItem['sgst_amount'] = 0;
                    $totalIgst += $lineGst;
                } else {
                    $pItem['cgst_amount'] = $lineGst / 2;
                    $pItem['sgst_amount'] = $lineGst / 2;
                    $pItem['igst_amount'] = 0;
                    $totalCgst += ($lineGst / 2);
                    $totalSgst += ($lineGst / 2);
                }
            }
            unset($pItem);

            $netAmount = round($taxableAmount + $totalGst, 2);
            $purchaseNo = self::generateNextPurchaseNumber();

            $purchase = Purchase::create([
                'purchase_no' => $purchaseNo,
                'invoice_no' => $request->input('invoice_no'),
                'invoice_date' => $request->input('invoice_date'),
                'supplier_id' => $request->input('supplier_id'),
                'pre_tax_amount' => $totalPreTaxBase,
                'total_amount' => $totalPreTaxBase,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'taxable_amount' => $taxableAmount,
                'cgst_amount' => $totalCgst,
                'sgst_amount' => $totalSgst,
                'igst_amount' => $totalIgst,
                'gst_amount' => $totalGst,
                'net_amount' => $netAmount,
                'payment_status' => strtolower($request->input('payment_mode')) === 'credit' ? 'Pending' : 'Paid',
                'status' => $status,
                'receiving_location' => $receivingLocation,
                'created_by' => $user->id,
                'posted_by' => ($status === 'POSTED') ? $user->id : null,
                'posted_at' => ($status === 'POSTED') ? Carbon::now() : null,
            ]);

            // Save line items
            foreach ($processedItems as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'batch_no' => $item['batch_no'],
                    'expiry_date' => $item['expiry_date'],
                    'quantity' => $item['quantity'],
                    'free_qty' => $item['free_qty'],
                    'purchase_rate' => $item['purchase_rate'],
                    'ptr' => $item['ptr'],
                    'mrp' => $item['mrp'],
                    'gst_rate' => $item['gst_rate'],
                    'cgst_amount' => $item['cgst_amount'],
                    'sgst_amount' => $item['sgst_amount'],
                    'igst_amount' => $item['igst_amount'],
                    'gst_amount' => $item['gst_amount'],
                    'total_amount' => $item['total_amount'],
                    'rack' => $item['rack'] ?? null,
                    'shelf' => $item['shelf'] ?? null,
                    'bin' => $item['bin'] ?? null,
                ]);

                // INCREMENT LOCATION-SCOPED BATCH STOCK AT CENTRAL WAREHOUSE (outlet_id = 1)
                if ($status === 'POSTED') {
                    $totalNewUnits = ($item['quantity'] + $item['free_qty']) * (int) ($item['product']->units_per_pack ?? 10);
                    $sellingPrice = round($item['mrp'] * 0.90, 2);

                    $batch = Batch::where('product_id', $item['product_id'])
                                  ->where('batch_no', $item['batch_no'])
                                  ->first();

                    if ($batch) {
                        $batch->update([
                            'expiry_date' => $item['expiry_date'],
                            'purchase_rate' => $item['purchase_rate'],
                            'mrp' => $item['mrp'],
                            'selling_price' => $sellingPrice,
                            'updated_by' => $user->id,
                        ]);
                    } else {
                        $batch = Batch::create([
                            'product_id' => $item['product_id'],
                            'batch_no' => $item['batch_no'],
                            'expiry_date' => $item['expiry_date'],
                            'purchase_rate' => $item['purchase_rate'],
                            'mrp' => $item['mrp'],
                            'selling_price' => $sellingPrice,
                            'stock_qty' => 0,
                            'status' => 'active',
                            'is_active' => true,
                            'created_by' => $user->id,
                        ]);
                    }

                    $batch->incrementLocationStock($receivingOutletId, $totalNewUnits);

                    if (!empty($item['rack']) && !empty($item['shelf'])) {
                        $ls = $batch->locationStockFor($receivingOutletId);
                        $ls->assignLocation($item['rack'], $item['shelf'], $item['bin'] ?? null);
                        $batch->assignLocation($item['rack'], $item['shelf'], $item['bin'] ?? null);
                    }

                    ShortbookService::recalculate($item['product_id'], 'Purchase');
                }
            }

            // Auto-record Cashbook entry if POSTED and paid in Cash
            if ($status === 'POSTED' && $request->input('payment_mode') === 'Cash') {
                $lastCash = CashbookEntry::orderBy('id', 'desc')->first();
                $prevBalance = $lastCash ? (float)$lastCash->running_balance : 0;
                CashbookEntry::create([
                    'entry_date' => $request->input('invoice_date'),
                    'type' => 'expense',
                    'reference_no' => $purchase->purchase_no,
                    'description' => "Supplier Purchase Inv #{$purchase->invoice_no}",
                    'cash_in' => 0,
                    'cash_out' => $netAmount,
                    'running_balance' => $prevBalance - $netAmount,
                    'created_by' => $user->id,
                ]);
            }

            log_activity('Purchase', 'Create Purchase', "Saved Purchase Entry {$purchase->purchase_no} (Status: {$status}) Net: Rs. {$purchase->net_amount}");

            $msg = ($status === 'POSTED') ? "Purchase Invoice {$purchase->purchase_no} POSTED successfully & inventory stock updated!" : "Purchase Invoice {$purchase->purchase_no} saved as DRAFT!";
            return redirect()->route('purchase.history')->with('success', $msg);
        });
    }

    public function history(Request $request)
    {
        $search = trim($request->input('search', ''));
        $supplierId = $request->input('supplier_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = Purchase::with(['supplier', 'creator', 'items.product'])->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('purchase_no', 'like', "%{$search}%")
                  ->orWhere('invoice_no', 'like', "%{$search}%")
                  ->orWhereHas('supplier', fn($s) => $s->where('name', 'like', "%{$search}%"));
            });
        }

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        if ($fromDate && $toDate) {
            $query->whereBetween('invoice_date', [$fromDate, $toDate]);
        }

        $purchases = $query->paginate(15);
        $suppliers = Supplier::orderBy('name')->get();

        return view('modules.purchase.history', compact('purchases', 'suppliers', 'search', 'supplierId', 'fromDate', 'toDate'));
    }

    public function show($id)
    {
        $purchase = Purchase::with(['supplier', 'creator', 'items.product'])->findOrFail($id);
        return view('modules.purchase.show', compact('purchase'));
    }

    public function returnIndex(Request $request)
    {
        $search = trim($request->input('search', ''));
        $purchases = Purchase::with(['supplier', 'items.product', 'items.batch'])
                             ->where('payment_status', 'Paid')
                             ->latest()
                             ->take(20)
                             ->get();

        return view('modules.purchase.return', compact('purchases', 'search'));
    }

    public function storeReturn(Request $request)
    {
        $user = Auth::user();
        $userOutletId = $user ? ($user->outlet_id ?: 1) : 1;
        $userOutlet = \App\Models\Outlet::find($userOutletId);
        if ($userOutlet && !$userOutlet->canPerformExternalProcurement()) {
            return response()->json([
                'success' => false,
                'message' => 'Direct supplier returns are strictly prohibited for mandatory procurement franchise outlets.',
            ], 403);
        }

        $request->validate([
            'purchase_id' => 'required|exists:purchases,id',
            'reason' => 'required|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'required|exists:purchase_items,id',
            'items.*.return_qty' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($request) {
            $purchase = Purchase::with('items.batch')->findOrFail($request->input('purchase_id'));
            $returnItems = $request->input('items');
            $receivingOutletId = 1;

            foreach ($returnItems as $ri) {
                $pItem = PurchaseItem::findOrFail($ri['purchase_item_id']);
                $retQty = (int) $ri['return_qty'];

                if ($retQty > $pItem->quantity) {
                    return back()->with('error', "Return quantity ({$retQty}) cannot exceed purchased quantity ({$pItem->quantity}).");
                }

                if ($pItem->batch) {
                    $availableWH = $pItem->batch->getStockForOutlet($receivingOutletId);
                    if ($availableWH < $retQty) {
                        return back()->with('error', "Insufficient Warehouse stock ({$availableWH}) to process return of {$retQty} units.");
                    }
                    $pItem->batch->decrementLocationStock($receivingOutletId, $retQty);
                    ShortbookService::recalculate($pItem->product_id, 'PurchaseReturn');
                }
            }

            return back()->with('success', "Purchase Return processed successfully. Supplier credit updated!");
        });
    }
}
