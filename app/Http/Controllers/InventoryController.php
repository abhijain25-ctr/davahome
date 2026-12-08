<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Product;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class InventoryController extends Controller
{
    /**
     * Display Inventory Batches, Low Stock, Expiry, Zero Stock, and Inactive status.
     */
    public function index(Request $request)
    {
        $query = Batch::with(['product.company', 'deactivator']);

        // KPI Counts across all inventory records
        $kpiActiveStockCount = Batch::where('is_active', true)->where('stock_qty', '>', 0)->count();
        $kpiLowStockCount = Batch::where('is_active', true)
            ->where('stock_qty', '>', 0)
            ->whereHas('product', function ($q) {
                $q->whereColumn('batches.stock_qty', '<=', 'products.min_stock_level');
            })->count();
        $kpiOutOfStockCount = Batch::where('is_active', true)->where('stock_qty', '=', 0)->count();
        $kpiExpiredCount = Batch::where('is_active', true)->whereDate('expiry_date', '<', now()->startOfDay())->count();
        $kpiInactiveCount = Batch::where('is_active', false)->count();

        // Filter handling
        $filter = $request->input('filter', 'active');

        if ($filter === 'active') {
            $query->where('is_active', true)->where('stock_qty', '>', 0);
        } elseif ($filter === 'zero_stock' || $filter === 'out_of_stock') {
            $query->where('is_active', true)->where('stock_qty', '=', 0);
        } elseif ($filter === 'inactive') {
            $query->where('is_active', false);
        } elseif ($filter === 'low_stock') {
            $query->where('is_active', true)->where('stock_qty', '>', 0)
                  ->whereHas('product', function ($q) {
                      $q->whereColumn('batches.stock_qty', '<=', 'products.min_stock_level');
                  });
        } elseif ($filter === 'healthy') {
            $query->where('is_active', true)
                  ->whereHas('product', function ($q) {
                      $q->whereColumn('batches.stock_qty', '>', 'products.min_stock_level');
                  });
        } elseif ($filter === 'expiring') {
            $query->where('is_active', true)
                  ->whereDate('expiry_date', '>=', now())
                  ->whereDate('expiry_date', '<=', now()->addMonths(6));
        } elseif ($filter === 'expired') {
            $query->where('is_active', true)->whereDate('expiry_date', '<', now()->startOfDay());
        } elseif ($filter === 'all') {
            // Show all records (active, zero stock, inactive)
        } else {
            $query->where('is_active', true)->where('stock_qty', '>', 0);
        }

        // Search Filter
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%")
                        ->orWhere('composition', 'like', "%{$search}%")
                        ->orWhere('product_code', 'like', "%{$search}%")
                        ->orWhere('hsn_code', 'like', "%{$search}%");
                  });
            });
        }

        $batches = $query->orderBy('expiry_date', 'asc')->paginate(15);
        $products = Product::where('status', 'active')->orderBy('name')->get();
        $adjustments = StockAdjustment::with(['product', 'batch', 'creator'])->latest()->take(10)->get();

        return view('modules.inventory.index', compact(
            'batches', 'products', 'adjustments', 'filter',
            'kpiActiveStockCount', 'kpiLowStockCount', 'kpiOutOfStockCount',
            'kpiExpiredCount', 'kpiInactiveCount'
        ));
    }

    /**
     * Store new batch stock.
     */
    public function storeBatch(Request $request)
    {
        $user = Auth::user();
        $userOutletId = $user ? ($user->outlet_id ?: 1) : 1;
        $userOutlet = \App\Models\Outlet::find($userOutletId);
        if ($userOutlet && !$userOutlet->canPerformExternalProcurement()) {
            return response()->json([
                'success' => false,
                'message' => 'Direct batch stock creation is strictly prohibited for mandatory procurement franchise outlets. Stock must be received via Central Warehouse transfer.',
            ], 403);
        }

        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'batch_no' => 'required|string|max:100',
            'mfg_date' => 'nullable|date',
            'expiry_date' => 'required|date',
            'purchase_rate' => 'required|numeric|min:0',
            'mrp' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock_qty' => 'required|integer|min:0',
        ]);

        $validated['is_active'] = true;
        $validated['created_by'] = Auth::id();
        $batch = Batch::create($validated);

        \App\Services\ShortbookService::recalculate($batch->product_id, 'Stock Adjustment');

        log_activity('Inventory', 'Add Batch', "Added new stock batch {$batch->batch_no} for product ID {$batch->product_id} with Qty {$batch->stock_qty}.");

        return redirect()->route('inventory.index')->with('success', "Batch '{$batch->batch_no}' added to inventory successfully!");
    }

    /**
     * Perform Stock Adjustment / Physical Stock Audit.
     */
    public function adjustStock(Request $request)
    {
        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'type' => 'required|in:Add,Subtract',
            'quantity' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
        ]);

        $batch = Batch::findOrFail($validated['batch_id']);

        if ($validated['type'] === 'Subtract' && $batch->stock_qty < $validated['quantity']) {
            return back()->with('error', "Cannot subtract {$validated['quantity']} units. Current stock is only {$batch->stock_qty}.");
        }

        if ($validated['type'] === 'Add') {
            $batch->increment('stock_qty', $validated['quantity']);
        } else {
            $batch->decrement('stock_qty', $validated['quantity']);
        }

        \App\Services\ShortbookService::recalculate($batch->product_id, 'Stock Adjustment');

        $adjustmentNo = 'ADJ-' . date('Ymd') . '-' . rand(100, 999);
        $adjustment = StockAdjustment::create([
            'adjustment_no' => $adjustmentNo,
            'batch_id' => $batch->id,
            'product_id' => $batch->product_id,
            'type' => $validated['type'],
            'quantity' => $validated['quantity'],
            'reason' => $validated['reason'],
            'created_by' => Auth::id(),
        ]);

        log_activity('Stock Audit', 'Adjustment', "Stock {$validated['type']} of {$validated['quantity']} units for Batch {$batch->batch_no}. Reason: {$validated['reason']}");

        return redirect()->route('inventory.index')->with('success', "Stock adjustment {$adjustmentNo} processed successfully!");
    }

    /**
     * Manually Deactivate a Batch (Soft Lifecycle Deactivation).
     * Preserves all purchase, sales, return, and stock movement history.
     */
    public function deactivateBatch(Request $request, $id)
    {
        $batch = Batch::with('product')->findOrFail($id);

        $validated = $request->validate([
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        $reason = $validated['reason'] . ($request->filled('notes') ? ' - ' . $validated['notes'] : '');

        $batch->update([
            'is_active' => false,
            'deactivated_at' => now(),
            'deactivated_by' => Auth::id(),
            'deactivation_reason' => $reason,
        ]);

        log_activity(
            'Inventory',
            'Deactivate Batch',
            "Deactivated Batch {$batch->batch_no} for Product {$batch->product->name}. Reason: {$reason}"
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Batch '{$batch->batch_no}' has been deactivated. Historical records remain intact.",
                'batch' => $batch,
            ]);
        }

        return redirect()->back()->with('success', "Batch '{$batch->batch_no}' has been deactivated. Historical records remain intact.");
    }

    /**
     * Reactivate a previously deactivated Batch.
     */
    public function reactivateBatch(Request $request, $id)
    {
        $batch = Batch::with('product')->findOrFail($id);

        $batch->update([
            'is_active' => true,
            'deactivated_at' => null,
            'deactivated_by' => null,
            'deactivation_reason' => null,
        ]);

        log_activity(
            'Inventory',
            'Reactivate Batch',
            "Reactivated Batch {$batch->batch_no} for Product {$batch->product->name}."
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Batch '{$batch->batch_no}' reactivated successfully.",
                'batch' => $batch,
            ]);
        }

        return redirect()->back()->with('success', "Batch '{$batch->batch_no}' reactivated successfully.");
    }

    /**
     * API: Get Comprehensive Batch Detail & Multi-Location Stock Breakdown.
     */
    public function batchDetailApi($id)
    {
        $batch = Batch::with(['product.company', 'deactivator', 'adjustments.creator'])->findOrFail($id);

        $warehouseQty = (int) $batch->stock_qty;
        $locationStocks = \App\Models\LocationStock::where('batch_id', $batch->id)->get()->keyBy('outlet_id');

        $outlets = \App\Models\Outlet::where('status', 'Active')->get()->map(function ($o) use ($locationStocks) {
            $ls = $locationStocks->get($o->id);
            $qty = $ls ? (int) $ls->physical_qty : 0;
            $reserved = $ls ? (int) $ls->reserved_qty : 0;
            $available = $ls ? (int) $ls->available_qty : 0;
            return [
                'id' => $o->id,
                'store_code' => $o->store_code,
                'store_name' => $o->store_name,
                'city' => $o->city,
                'qty' => $qty,
                'reserved_qty' => $reserved,
                'available_qty' => $available,
            ];
        });

        $outletStockTotal = $outlets->sum('qty');
        $consolidatedTotalQty = $warehouseQty + $outletStockTotal;

        $actionRecommendation = [
            'type' => 'NONE',
            'label' => '',
            'url' => '',
        ];

        if ($consolidatedTotalQty == 0) {
            $actionRecommendation = [
                'type' => 'CREATE_PO',
                'label' => 'CREATE PURCHASE ORDER',
                'url' => route('outlet-po.index'),
            ];
        } else if ($warehouseQty > 0) {
            $actionRecommendation = [
                'type' => 'TRANSFER_STOCK',
                'label' => 'TRANSFER FROM WAREHOUSE',
                'url' => route('outlet-po.index'),
            ];
        }

        return response()->json([
            'success' => true,
            'batch' => $batch,
            'warehouse_qty' => $warehouseQty,
            'outlets' => $outlets,
            'consolidated_total_qty' => $consolidatedTotalQty,
            'action_recommendation' => $actionRecommendation,
        ]);
    }

    /**
     * Update Batch Rates / Pricing.
     */
    public function updateBatchRate(Request $request, $id)
    {
        $batch = Batch::findOrFail($id);

        $validated = $request->validate([
            'mrp' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'purchase_rate' => 'nullable|numeric|min:0',
        ]);

        $oldMrp = $batch->mrp;
        $oldPrice = $batch->selling_price;

        $batch->mrp = $validated['mrp'];
        $batch->selling_price = $validated['selling_price'];
        if (isset($validated['purchase_rate'])) {
            $batch->purchase_rate = $validated['purchase_rate'];
        }
        $batch->save();

        log_activity(
            'Inventory',
            'Update Batch Rate',
            "Updated Batch {$batch->batch_no} Rates: MRP Rs. {$oldMrp} -> Rs. {$batch->mrp}, D.Price Rs. {$oldPrice} -> Rs. {$batch->selling_price}."
        );

        return redirect()->route('inventory.index')->with('success', "Rates for Batch '{$batch->batch_no}' updated successfully!");
    }

    /**
     * Admin Central Batch & Pricing Control Workspace.
     */
    public function batchPricing(Request $request)
    {
        $query = Batch::with(['product.company', 'priceHistories.creator']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%")
                         ->orWhere('composition', 'like', "%{$search}%")
                         ->orWhere('product_code', 'like', "%{$search}%");
                  });
            });
        }

        $batches = $query->orderBy('updated_at', 'desc')->paginate(15);
        $products = Product::where('status', 'active')->orderBy('name')->get();

        return view('modules.inventory.batch_pricing', compact('batches', 'products'));
    }

    /**
     * Central Batch Discount & D.Price Two-Way Sync Engine.
     */
    public function updateBatchDiscountPricing(Request $request, $id)
    {
        $batch = Batch::with('product')->findOrFail($id);

        $discPctInput = $request->input('discount_percent');
        $discAmtInput = $request->input('discount_amount');
        $reason = trim($request->input('reason', 'Management Pricing Revision'));

        $mrp = (float) $batch->mrp;
        if ($mrp <= 0) {
            return back()->with('error', "Cannot set discount for batch with zero or invalid MRP.");
        }

        $calcPct = 0.00;
        $calcAmt = 0.00;

        if ($discAmtInput !== null && $discAmtInput !== '') {
            $calcAmt = (float) $discAmtInput;
            if ($calcAmt < 0) {
                return back()->with('error', "Discount amount cannot be negative.");
            }
            if ($calcAmt > $mrp) {
                return back()->with('error', "Discount amount (Rs. {$calcAmt}) cannot exceed MRP (Rs. {$mrp}).");
            }
            $calcPct = round(($calcAmt / $mrp) * 100, 2);
        } elseif ($discPctInput !== null && $discPctInput !== '') {
            $calcPct = (float) $discPctInput;
            if ($calcPct < 0 || $calcPct > 100) {
                return back()->with('error', "Discount percentage must be between 0% and 100%.");
            }
            $calcAmt = round(($mrp * $calcPct) / 100, 2);
        } else {
            $calcPct = 0.00;
            $calcAmt = 0.00;
        }

        $newDPrice = max(0.00, round($mrp - $calcAmt, 2));

        $oldMrp = (float) $batch->mrp;
        $oldPct = (float) ($batch->discount_percent ?? 0);
        $oldAmt = (float) ($batch->discount_amount ?? 0);
        $oldPrice = (float) $batch->selling_price;

        $batch->update([
            'discount_percent' => $calcPct,
            'discount_amount' => $calcAmt,
            'selling_price' => $newDPrice,
        ]);

        \App\Models\BatchPriceHistory::create([
            'batch_id' => $batch->id,
            'product_id' => $batch->product_id,
            'batch_no' => $batch->batch_no,
            'mrp' => $mrp,
            'old_discount_pct' => $oldPct,
            'old_discount_amount' => $oldAmt,
            'old_d_price' => $oldPrice,
            'new_discount_pct' => $calcPct,
            'new_discount_amount' => $calcAmt,
            'new_d_price' => $newDPrice,
            'reason' => $reason ?: 'Management Pricing Revision',
            'created_by' => Auth::id(),
            'created_by_name' => Auth::user() ? Auth::user()->name : 'System Admin',
        ]);

        log_activity(
            'Batch Pricing',
            'Update Batch Rate',
            "Updated Batch {$batch->batch_no} Discount: {$calcPct}% (Rs. {$calcAmt}), D.Price: Rs. {$newDPrice} across all outlets."
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'batch' => $batch,
                'message' => "Pricing for Batch '{$batch->batch_no}' updated to D.Price Rs. {$newDPrice}! Applied across all outlets."
            ]);
        }

        return redirect()->back()->with('success', "Pricing for Batch '{$batch->batch_no}' updated to D.Price Rs. {$newDPrice}! Applied across all outlets.");
    }

    /**
     * API: Get Outlet Availability for Batch.
     */
    public function batchOutletsApi($id)
    {
        $batch = Batch::with('product')->findOrFail($id);
        
        $locationStocks = \App\Models\LocationStock::where('batch_id', $batch->id)->get();
        $outlets = \App\Models\Outlet::where('status', 'Active')->get()->map(function ($o) use ($locationStocks) {
            $ls = $locationStocks->firstWhere('outlet_id', $o->id);
            $qty = $ls ? (int) $ls->physical_qty : 0;
            return [
                'name' => $o->store_name,
                'code' => $o->store_code,
                'qty' => $qty,
                'status' => $qty > 0 ? 'Available' : 'Out of Stock',
            ];
        })->toArray();

        return response()->json([
            'batch' => $batch,
            'outlets' => $outlets
        ]);
    }

    /**
     * API: Get Pricing Audit History for Batch.
     */
    public function batchPriceHistoryApi($id)
    {
        $batch = Batch::with('product')->findOrFail($id);
        $histories = \App\Models\BatchPriceHistory::where('batch_id', $id)
            ->latest()
            ->take(20)
            ->get();

        return response()->json([
            'batch' => $batch,
            'histories' => $histories
        ]);
    }

    /**
     * Export Inventory Stock & Batches to Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $query = Batch::with('product.company');

        $filter = $request->input('filter', 'active');
        if ($filter === 'active') {
            $query->where('is_active', true)->where('stock_qty', '>', 0);
        } elseif ($filter === 'zero_stock' || $filter === 'out_of_stock') {
            $query->where('is_active', true)->where('stock_qty', '=', 0);
        } elseif ($filter === 'inactive') {
            $query->where('is_active', false);
        } elseif ($filter === 'low_stock') {
            $query->where('is_active', true)->where('stock_qty', '>', 0)
                  ->whereHas('product', function ($q) {
                      $q->whereColumn('batches.stock_qty', '<=', 'products.min_stock_level');
                  });
        } elseif ($filter === 'expiring') {
            $query->where('is_active', true)
                  ->whereDate('expiry_date', '>=', now())
                  ->whereDate('expiry_date', '<=', now()->addMonths(6));
        } elseif ($filter === 'expired') {
            $query->where('is_active', true)->whereDate('expiry_date', '<', now()->startOfDay());
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', function ($pq) use ($search) {
                    $pq->where('name', 'like', "%{$search}%")
                      ->orWhere('composition', 'like', "%{$search}%")
                      ->orWhere('product_code', 'like', "%{$search}%");
                })->orWhere('batch_no', 'like', "%{$search}%");
            });
        }

        $batches = $query->orderBy('expiry_date', 'asc')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Inventory Audit');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 10,
                'name' => 'Arial'
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '16833B']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D0D0D0']
                ]
            ]
        ];

        $headers = [
            'Sr. No.',
            'Medicine Product',
            'Product Code',
            'Generic / Salt',
            'Manufacturer / Brand',
            'Pack Size',
            'Batch No.',
            'Expiry Date',
            'Rack Location',
            'Stock Qty',
            'MRP (₹)',
            'Selling Price (₹)',
            'Status',
            'Stock Status'
        ];

        $colChar = 'A';
        foreach ($headers as $headerText) {
            $sheet->setCellValue($colChar . '1', $headerText);
            $colChar++;
        }

        $sheet->getStyle('A1:N1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $row = 2;
        $srNo = 1;

        foreach ($batches as $b) {
            $product = $b->product;
            $statusLabel = $b->is_active ? 'ACTIVE' : 'INACTIVE';
            $stockStatus = $b->is_active ? ($b->stock_qty == 0 ? 'OUT OF STOCK' : ($b->isLowStock() ? 'LOW STOCK' : 'HEALTHY')) : 'INACTIVE';

            $expiryDate = $b->expiry_date ? date('d-m-Y', strtotime($b->expiry_date)) : 'N/A';

            $sheet->setCellValue('A' . $row, $srNo++);
            $sheet->setCellValue('B' . $row, $product->name ?? 'N/A');
            $sheet->setCellValue('C' . $row, $product->product_code ?? ($product->hsn_code ?? 'N/A'));
            $sheet->setCellValue('D' . $row, $product->composition ?? 'N/A');
            $sheet->setCellValue('E' . $row, $product->company->name ?? 'N/A');
            $sheet->setCellValue('F' . $row, $product->pack_size ?? '10');
            $sheet->setCellValue('G' . $row, $b->batch_no);
            $sheet->setCellValue('H' . $row, $expiryDate);
            $sheet->setCellValue('I' . $row, $product->rack_number ?? 'General');
            $sheet->setCellValue('J' . $row, (int) $b->stock_qty);
            $sheet->setCellValue('K' . $row, (float) $b->mrp);
            $sheet->setCellValue('L' . $row, (float) $b->selling_price);
            $sheet->setCellValue('M' . $row, $statusLabel);
            $sheet->setCellValue('N' . $row, $stockStatus);

            $sheet->getStyle("A{$row}:N{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode('"₹"#,##0.00');
            $sheet->getStyle("L{$row}")->getNumberFormat()->setFormatCode('"₹"#,##0.00');

            $row++;
        }

        $lastRow = max(2, $row - 1);

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:N{$lastRow}");

        $filename = 'DavaHome_Inventory_Audit_' . date('Y-m-d') . '.xlsx';

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
