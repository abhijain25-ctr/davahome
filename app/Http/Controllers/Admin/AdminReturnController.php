<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminReturn;
use App\Models\AdminReturnItem;
use App\Models\Batch;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Services\ShortbookService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminReturnController extends Controller
{
    /**
     * Helper to generate unique return reference
     */
    protected static function generateReturnNo($prefix = 'RET')
    {
        $todayStr = Carbon::now('Asia/Kolkata')->format('Ymd');
        $code = $prefix . '-' . $todayStr . '-';

        $latest = AdminReturn::where('return_no', 'LIKE', $code . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($latest && preg_match('/-(\d{4})$/', $latest->return_no, $matches)) {
            $seq = (int) $matches[1] + 1;
        } else {
            $seq = 1;
        }

        return $code . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Display Returns Landing Page & History Log
     */
    public function index(Request $request)
    {
        $outlets = Outlet::orderBy('store_code')->get();
        $suppliers = Supplier::orderBy('name')->get();

        $query = AdminReturn::with(['outlet', 'supplier', 'submitter', 'items.product'])
            ->orderBy('id', 'desc');

        if ($request->filled('return_no')) {
            $query->where('return_no', 'like', '%' . trim($request->return_no) . '%');
        }

        if ($request->filled('return_type')) {
            $query->where('return_type', $request->return_type);
        }

        if ($request->filled('outlet_id') && $request->outlet_id !== 'all') {
            $query->where('outlet_id', $request->outlet_id);
        }

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('return_date', [$request->from_date, $request->to_date]);
        }

        $returns = $query->paginate(15)->withQueryString();

        // Summary KPI Stats
        $totalReturnsCount = AdminReturn::count();
        $totalStockLossVal = (float) AdminReturn::where('return_type', 'STOCK_LOSS')->where('status', 'APPROVED')->sum('total_amount');
        $totalSupplierReturnVal = (float) AdminReturn::where('return_type', 'SUPPLIER_RETURN')->where('status', 'APPROVED')->sum('total_amount');
        $pendingApprovalsCount = AdminReturn::where('status', 'PENDING_APPROVAL')->count();

        return view('modules.returns.index', compact(
            'returns', 'outlets', 'suppliers',
            'totalReturnsCount', 'totalStockLossVal', 'totalSupplierReturnVal', 'pendingApprovalsCount'
        ));
    }

    /**
     * Create Outlet Stock Loss / Write-Off Form
     */
    public function createStockLoss()
    {
        $outlets = Outlet::orderBy('store_code')->get();
        $reasons = [
            'Expired' => 'Expired Stock',
            'Damaged' => 'Physical Damage / Broken Packaging',
            'Broken' => 'Glass/Bottle Breakage',
            'Leakage' => 'Fluid Leakage / Spoilage',
            'Spoilage' => 'Storage Failure / Spoilage',
            'Quality Issue' => 'Quality Concern / Discoloration',
            'Other' => 'Other Operational Loss',
        ];

        return view('modules.returns.stock_loss_create', compact('outlets', 'reasons'));
    }

    /**
     * Store Stock Loss / Write-Off Transaction
     */
    public function storeStockLoss(Request $request)
    {
        $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'return_date' => 'required|date',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.batch_id' => 'required|exists:batches,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.reason' => 'nullable|string|max:255',
        ], [
            'items.required' => 'Please add at least one stock item to record a loss/write-off.',
        ]);

        return DB::transaction(function () use ($request) {
            $user = Auth::user();
            $outletId = $request->outlet_id;
            $itemsData = $request->input('items');

            $subtotal = 0;
            $taxableTotal = 0;
            $gstTotal = 0;
            $lineItemsToCreate = [];

            foreach ($itemsData as $itemInput) {
                $batch = Batch::with('product')->lockForUpdate()->findOrFail($itemInput['batch_id']);
                $qty = (int) $itemInput['quantity'];

                if ($batch->stock_qty < $qty) {
                    return back()->withInput()->with('error', "Stock loss quantity ({$qty}) for batch {$batch->batch_no} exceeds available stock ({$batch->stock_qty}).");
                }

                $purchaseRate = (float) ($batch->purchase_rate > 0 ? $batch->purchase_rate : $batch->mrp);
                $gstRate = (float) ($batch->product->gst_rate ?? 0);

                // Compute pre-tax taxable amount & tax
                $lineTotal = $qty * $purchaseRate;
                if ($gstRate > 0) {
                    $taxable = round($lineTotal / (1 + ($gstRate / 100)), 2);
                    $gstAmt = round($lineTotal - $taxable, 2);
                } else {
                    $taxable = $lineTotal;
                    $gstAmt = 0;
                }

                $subtotal += $lineTotal;
                $taxableTotal += $taxable;
                $gstTotal += $gstAmt;

                $lineItemsToCreate[] = [
                    'product_id' => $batch->product_id,
                    'batch_id' => $batch->id,
                    'batch_no' => $batch->batch_no,
                    'expiry_date' => $batch->expiry_date,
                    'quantity' => $qty,
                    'purchase_rate' => $purchaseRate,
                    'mrp' => (float) $batch->mrp,
                    'selling_price' => (float) ($batch->selling_price ?: $batch->mrp),
                    'gst_rate' => $gstRate,
                    'taxable_amount' => $taxable,
                    'gst_amount' => $gstAmt,
                    'total_amount' => $lineTotal,
                    'reason' => $itemInput['reason'] ?? $request->reason,
                ];
            }

            $returnNo = self::generateReturnNo('RET-SL');
            $empName = $user ? $user->name : 'System Admin';
            $empCode = $user ? ($user->employee_code ?: 'EMP-' . $user->id) : 'ADMIN';

            $adminReturn = AdminReturn::create([
                'return_no' => $returnNo,
                'return_type' => 'STOCK_LOSS',
                'outlet_id' => $outletId,
                'return_date' => $request->return_date,
                'reason' => trim($request->reason),
                'notes' => trim($request->notes),
                'subtotal_amount' => $subtotal,
                'taxable_amount' => $taxableTotal,
                'cgst_amount' => 0,
                'sgst_amount' => 0,
                'igst_amount' => 0,
                'tax_amount' => $gstTotal,
                'total_amount' => $subtotal,
                'expected_credit' => 0,
                'status' => 'PENDING_APPROVAL',
                'submitted_by' => $user ? $user->id : null,
                'employee_name' => $empName,
                'employee_code' => $empCode,
            ]);

            foreach ($lineItemsToCreate as $itemArr) {
                $adminReturn->items()->create($itemArr);
            }

            log_activity('Returns', 'Stock Loss Submitted', "Submitted Stock Loss Write-Off {$returnNo} for ₹" . number_format($subtotal, 2));

            return redirect()->route('admin.returns.show', $adminReturn->id)
                ->with('success', "Stock Loss Write-Off {$returnNo} submitted successfully! Status: PENDING APPROVAL.");
        });
    }

    /**
     * Create Supplier / Distributor Return Form
     */
    public function createSupplierReturn()
    {
        $outlets = Outlet::orderBy('store_code')->get();
        $suppliers = Supplier::orderBy('name')->get();
        $reasons = [
            'Batch Recall' => 'Supplier Batch Recall Notice',
            'Wrong Product' => 'Wrong Product Supplied',
            'Wrong Batch' => 'Wrong Batch Delivered',
            'Quality Complaint' => 'Quality Concern / Defect',
            'Short Expiry' => 'Short Expiry Stock Supplied',
            'Excess Supply' => 'Excess Supply / Billed in Error',
            'Commercial Return' => 'Commercial Agreed Return',
            'Other' => 'Other Supplier Return Reason',
        ];

        return view('modules.returns.supplier_return_create', compact('outlets', 'suppliers', 'reasons'));
    }

    /**
     * Store Supplier / Distributor Return Transaction
     */
    public function storeSupplierReturn(Request $request)
    {
        $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_id' => 'nullable|exists:purchases,id',
            'return_date' => 'required|date',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_id' => 'nullable|exists:batches,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.purchase_rate' => 'required|numeric|min:0',
            'items.*.gst_rate' => 'required|numeric|min:0',
        ], [
            'supplier_id.required' => 'Please select the target Distributor / Supplier for this return.',
            'items.required' => 'Please add at least one line item to record a supplier return.',
        ]);

        return DB::transaction(function () use ($request) {
            $user = Auth::user();
            $outletId = $request->outlet_id;
            $supplierId = $request->supplier_id;
            $purchaseId = $request->purchase_id;
            $itemsData = $request->input('items');

            $supplier = Supplier::findOrFail($supplierId);

            $subtotal = 0;
            $taxableTotal = 0;
            $cgstTotal = 0;
            $sgstTotal = 0;
            $igstTotal = 0;
            $gstTotal = 0;
            $grandTotal = 0;

            $lineItemsToCreate = [];

            // Determine Inter-state vs Intra-state tax split
            $supplierState = strtolower(trim($supplier->state ?? 'Rajasthan'));
            $isInterState = !str_contains($supplierState, 'rajasthan');

            foreach ($itemsData as $itemInput) {
                $productId = $itemInput['product_id'];
                $batchId = $itemInput['batch_id'] ?? null;
                $qty = (int) $itemInput['quantity'];
                $rate = (float) $itemInput['purchase_rate'];
                $gstRate = (float) $itemInput['gst_rate'];

                $batchNo = $itemInput['batch_no'] ?? 'N/A';
                $expiryDate = $itemInput['expiry_date'] ?? null;
                $mrp = (float) ($itemInput['mrp'] ?? $rate);

                if ($batchId) {
                    $batch = Batch::lockForUpdate()->find($batchId);
                    if ($batch) {
                        if ($batch->stock_qty < $qty) {
                            return back()->withInput()->with('error', "Return quantity ({$qty}) for batch {$batch->batch_no} exceeds available stock ({$batch->stock_qty}).");
                        }
                        $batchNo = $batch->batch_no;
                        $expiryDate = $batch->expiry_date;
                        $mrp = (float) $batch->mrp;
                    }
                }

                $taxableLine = round($qty * $rate, 2);
                $gstLine = round(($taxableLine * $gstRate) / 100, 2);
                $lineTotal = $taxableLine + $gstLine;

                $subtotal += $taxableLine;
                $taxableTotal += $taxableLine;
                $gstTotal += $gstLine;

                if ($isInterState) {
                    $igstTotal += $gstLine;
                } else {
                    $cgstTotal += round($gstLine / 2, 2);
                    $sgstTotal += round($gstLine / 2, 2);
                }

                $grandTotal += $lineTotal;

                $lineItemsToCreate[] = [
                    'product_id' => $productId,
                    'batch_id' => $batchId,
                    'batch_no' => $batchNo,
                    'expiry_date' => $expiryDate,
                    'quantity' => $qty,
                    'purchase_rate' => $rate,
                    'mrp' => $mrp,
                    'selling_price' => $mrp,
                    'gst_rate' => $gstRate,
                    'taxable_amount' => $taxableLine,
                    'gst_amount' => $gstLine,
                    'total_amount' => $lineTotal,
                    'reason' => $itemInput['reason'] ?? $request->reason,
                ];
            }

            $returnNo = self::generateReturnNo('RET-PR');
            $empName = $user ? $user->name : 'System Admin';
            $empCode = $user ? ($user->employee_code ?: 'EMP-' . $user->id) : 'ADMIN';

            $adminReturn = AdminReturn::create([
                'return_no' => $returnNo,
                'return_type' => 'SUPPLIER_RETURN',
                'outlet_id' => $outletId,
                'supplier_id' => $supplierId,
                'purchase_id' => $purchaseId,
                'return_date' => $request->return_date,
                'reason' => trim($request->reason),
                'notes' => trim($request->notes),
                'subtotal_amount' => $subtotal,
                'taxable_amount' => $taxableTotal,
                'cgst_amount' => $cgstTotal,
                'sgst_amount' => $sgstTotal,
                'igst_amount' => $igstTotal,
                'tax_amount' => $gstTotal,
                'total_amount' => $grandTotal,
                'expected_credit' => $grandTotal,
                'status' => 'PENDING_APPROVAL',
                'submitted_by' => $user ? $user->id : null,
                'employee_name' => $empName,
                'employee_code' => $empCode,
            ]);

            foreach ($lineItemsToCreate as $itemArr) {
                $adminReturn->items()->create($itemArr);
            }

            log_activity('Returns', 'Supplier Return Submitted', "Submitted Supplier Return {$returnNo} to {$supplier->name} for ₹" . number_format($grandTotal, 2));

            return redirect()->route('admin.returns.show', $adminReturn->id)
                ->with('success', "Supplier Return {$returnNo} to {$supplier->name} submitted successfully! Status: PENDING APPROVAL.");
        });
    }

    /**
     * Show Return Transaction Details
     */
    public function show($id)
    {
        $adminReturn = AdminReturn::with([
            'outlet', 'supplier', 'purchase',
            'items.product', 'items.batch',
            'submitter', 'approver', 'rejecter'
        ])->findOrFail($id);

        return view('modules.returns.show', compact('adminReturn'));
    }

    /**
     * Approve Return & Reduce Batch Stock Idempotently
     */
    public function approve($id)
    {
        return DB::transaction(function () use ($id) {
            $adminReturn = AdminReturn::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($adminReturn->status !== 'PENDING_APPROVAL') {
                return back()->with('error', "Return {$adminReturn->return_no} is already {$adminReturn->status}. Stock cannot be reduced twice.");
            }

            $user = Auth::user();

            // Perform final server-side stock check for all items at return outlet
            $targetOutletId = (int) ($adminReturn->outlet_id ?: 1);
            foreach ($adminReturn->items as $item) {
                if ($item->batch_id) {
                    $batch = Batch::where('id', $item->batch_id)->lockForUpdate()->first();
                    $avail = $batch ? $batch->getStockForOutlet($targetOutletId) : 0;
                    if (!$batch || $avail < $item->quantity) {
                        return back()->with('error', "Cannot approve return: Item {$item->product->name} (Batch: {$item->batch_no}) has insufficient stock ({$avail}) at selected outlet for return of {$item->quantity} units.");
                    }
                }
            }

            // Deduct stock, create stock movement entry, update shortbook
            foreach ($adminReturn->items as $item) {
                if ($item->batch_id) {
                    $batch = Batch::where('id', $item->batch_id)->lockForUpdate()->first();
                    if ($batch) {
                        $batch->decrementLocationStock($targetOutletId, $item->quantity);

                        // Record Stock Adjustment Audit Entry
                        StockAdjustment::create([
                            'adjustment_no' => $adminReturn->return_no . '-' . $item->id,
                            'batch_id' => $batch->id,
                            'product_id' => $item->product_id,
                            'type' => 'Subtract',
                            'quantity' => $item->quantity,
                            'reason' => "Return {$adminReturn->return_no} ({$adminReturn->return_type}): {$adminReturn->reason}",
                            'created_by' => $user ? $user->id : null,
                            'updated_by' => $user ? $user->id : null,
                        ]);

                        ShortbookService::recalculate($item->product_id, 'Return');
                    }
                }
            }

            $adminReturn->status = 'APPROVED';
            $adminReturn->approved_by = $user ? $user->id : null;
            $adminReturn->approved_at = now();
            $adminReturn->save();

            log_activity('Returns', 'Return Approved', "Approved {$adminReturn->return_type} {$adminReturn->return_no}. Batch stock updated.");

            return back()->with('success', "✓ Return {$adminReturn->return_no} has been APPROVED! Batch stock updated successfully.");
        });
    }

    /**
     * Reject Return
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $adminReturn = AdminReturn::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($adminReturn->status !== 'PENDING_APPROVAL') {
                return back()->with('error', "Return {$adminReturn->return_no} is already {$adminReturn->status}.");
            }

            $user = Auth::user();
            $adminReturn->status = 'REJECTED';
            $adminReturn->rejected_by = $user ? $user->id : null;
            $adminReturn->rejected_at = now();
            $adminReturn->rejection_reason = trim($request->rejection_reason);
            $adminReturn->save();

            log_activity('Returns', 'Return Rejected', "Rejected {$adminReturn->return_no}. Reason: {$adminReturn->rejection_reason}");

            return back()->with('info', "❌ Return {$adminReturn->return_no} was REJECTED. Inventory remains unchanged.");
        });
    }

    /**
     * Export Return History to CSV
     */
    public function exportCsv(Request $request)
    {
        $query = AdminReturn::with(['outlet', 'supplier', 'submitter'])
            ->orderBy('id', 'desc');

        if ($request->filled('return_type')) {
            $query->where('return_type', $request->return_type);
        }

        if ($request->filled('outlet_id') && $request->outlet_id !== 'all') {
            $query->where('outlet_id', $request->outlet_id);
        }

        if ($request->filled('supplier_id') && $request->supplier_id !== 'all') {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $returns = $query->get();

        $filename = 'DAVAHOME_Returns_Export_' . date('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ];

        $callback = function () use ($returns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Return No', 'Type', 'Date', 'Outlet', 'Supplier',
                'Taxable Amount', 'GST Amount', 'Total Amount',
                'Status', 'Submitted By', 'Employee Code', 'Reason'
            ]);

            foreach ($returns as $r) {
                fputcsv($file, [
                    $r->return_no,
                    $r->return_type,
                    $r->return_date ? $r->return_date->format('d-m-Y') : '',
                    $r->outlet ? $r->outlet->store_name : '',
                    $r->supplier ? $r->supplier->name : 'N/A',
                    number_format($r->taxable_amount, 2, '.', ''),
                    number_format($r->tax_amount, 2, '.', ''),
                    number_format($r->total_amount, 2, '.', ''),
                    $r->status,
                    $r->employee_name,
                    $r->employee_code,
                    $r->reason,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * API: Search Batches available at specified Outlet
     */
    public function searchBatchesApi(Request $request)
    {
        $queryStr = trim($request->input('q', ''));

        $batchesQuery = Batch::with(['product'])
            ->where('stock_qty', '>', 0);

        if (!empty($queryStr)) {
            $like = "%{$queryStr}%";
            $batchesQuery->where(function ($q) use ($like) {
                $q->where('batch_no', 'LIKE', $like)
                  ->orWhereHas('product', function ($pq) use ($like) {
                      $pq->where('name', 'LIKE', $like)
                         ->orWhere('composition', 'LIKE', $like)
                         ->orWhere('product_code', 'LIKE', $like);
                  });
            });
        }

        $batches = $batchesQuery->orderBy('expiry_date', 'asc')->limit(30)->get();

        $result = $batches->map(function ($b) {
            $isExpired = strtotime($b->expiry_date) < time();
            return [
                'batch_id' => $b->id,
                'product_id' => $b->product_id,
                'product_name' => $b->product ? $b->product->name : 'Unknown Product',
                'product_code' => $b->product ? $b->product->product_code : '',
                'composition' => $b->product ? ($b->product->composition ?: $b->product->salt_composition) : '',
                'gst_rate' => (float) ($b->product ? $b->product->gst_rate : 0),
                'batch_no' => $b->batch_no,
                'expiry_date' => $b->expiry_date,
                'is_expired' => $isExpired,
                'mrp' => (float) $b->mrp,
                'purchase_rate' => (float) ($b->purchase_rate ?: $b->mrp),
                'stock_qty' => (int) $b->stock_qty,
            ];
        });

        return response()->json(['success' => true, 'batches' => $result]);
    }

    /**
     * API: Search Purchases for Supplier Return Linking
     */
    public function searchPurchasesApi(Request $request)
    {
        $supplierId = $request->input('supplier_id');
        $queryStr = trim($request->input('q', ''));

        $purchasesQuery = Purchase::with(['supplier', 'items.product', 'items.batch']);

        if ($supplierId) {
            $purchasesQuery->where('supplier_id', $supplierId);
        }

        if (!empty($queryStr)) {
            $like = "%{$queryStr}%";
            $purchasesQuery->where(function ($q) use ($like) {
                $q->where('invoice_no', 'LIKE', $like)
                  ->orWhere('purchase_no', 'LIKE', $like);
            });
        }

        $purchases = $purchasesQuery->latest('invoice_date')->limit(20)->get();

        $result = $purchases->map(function ($p) {
            return [
                'purchase_id' => $p->id,
                'purchase_no' => $p->purchase_no,
                'invoice_no' => $p->invoice_no,
                'invoice_date' => $p->invoice_date,
                'supplier_name' => $p->supplier ? $p->supplier->name : 'N/A',
                'total_amount' => (float) $p->total_amount,
                'items' => $p->items->map(function ($item) {
                    return [
                        'purchase_item_id' => $item->id,
                        'product_id' => $item->product_id,
                        'product_name' => $item->product ? $item->product->name : 'Unknown Product',
                        'product_code' => $item->product ? $item->product->product_code : '',
                        'batch_no' => $item->batch_no,
                        'expiry_date' => $item->expiry_date,
                        'quantity' => (int) $item->quantity,
                        'purchase_rate' => (float) $item->purchase_rate,
                        'mrp' => (float) $item->mrp,
                        'gst_rate' => (float) $item->gst_rate,
                        'batch_id' => $item->batch ? $item->batch->id : null,
                        'available_stock' => $item->batch ? (int) $item->batch->stock_qty : 0,
                    ];
                }),
            ];
        });

        return response()->json(['success' => true, 'purchases' => $result]);
    }
}
