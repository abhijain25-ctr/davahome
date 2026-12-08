<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ShortbookHistory;
use App\Models\Supplier;
use App\Services\ShortbookService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShortbookController extends Controller
{
    /**
     * Display Active Shortbook Page.
     */
    public function index(Request $request)
    {
        // Auto-recalculate active shortbook state for all products
        ShortbookService::recalculateAll('System Sync');

        $search = trim($request->input('search', ''));
        $statusFilter = $request->input('status', 'all');
        $supplierFilter = $request->input('supplier_id', 'all');

        $query = ShortbookHistory::with(['product.company', 'product.batches'])
            ->whereNull('fulfilled_at');

        if ($search !== '') {
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('composition', 'like', "%{$search}%")
                  ->orWhere('rack_number', 'like', "%{$search}%")
                  ->orWhereHas('batches', fn($b) => $b->where('batch_no', 'like', "%{$search}%"));
            });
        }

        if ($statusFilter === 'out_of_stock') {
            $query->where('status', 'OUT OF STOCK');
        } elseif ($statusFilter === 'low_stock') {
            $query->where('status', 'LOW STOCK');
        }

        $activeItems = $query->latest('entered_at')->get();

        // Map calculated fields (saleable stock, latest batch, supplier, suggested restock)
        $shortbookItems = $activeItems->map(function ($item) {
            $product = $item->product;
            $saleableStock = $product ? $product->saleableStock() : 0;
            $threshold = (int) ($product->shortbook_threshold ?? 10);
            $preferredLevel = $product->preferred_stock_level ?? ($threshold * 2);
            $suggestedRestock = max(0, $preferredLevel - $saleableStock);

            // Latest active batch info
            $batch = $product ? $product->batches()
                ->where('stock_qty', '>', 0)
                ->whereDate('expiry_date', '>=', now())
                ->orderBy('expiry_date', 'asc')
                ->first() : null;

            $item->current_stock = $saleableStock;
            $item->threshold_val = $threshold;
            $item->suggested_restock = $suggestedRestock;
            $item->batch_no = $batch->batch_no ?? 'N/A';
            $item->expiry_date = $batch->expiry_date ?? null;
            $item->mrp = $batch->mrp ?? 0;
            $item->purchase_rate = $batch->purchase_rate ?? 0;
            $item->supplier_name = 'Preferred Supplier';
            
            return $item;
        });

        if ($supplierFilter !== 'all') {
            // Option to filter by supplier if needed
        }

        $totalItems = $shortbookItems->count();
        $outOfStockCount = $shortbookItems->where('status', 'OUT OF STOCK')->count();
        $lowStockCount = $shortbookItems->where('status', 'LOW STOCK')->count();
        $suppliers = Supplier::where('status', 'active')->orderBy('name')->get();
        $allProducts = Product::where('status', 'active')->orderBy('name')->get();

        return view('modules.shortbook.index', compact(
            'shortbookItems', 'totalItems', 'outOfStockCount', 'lowStockCount', 
            'search', 'statusFilter', 'supplierFilter', 'suppliers', 'allProducts'
        ));
    }

    /**
     * Display Shortbook History Page (Fulfilled & Audit Entries).
     */
    public function history(Request $request)
    {
        $search = trim($request->input('search', ''));
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = ShortbookHistory::with(['product', 'creator'])->latest('entered_at');

        if ($search !== '') {
            $query->whereHas('product', fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('composition', 'like', "%{$search}%"));
        }

        if ($fromDate && $toDate) {
            $query->whereBetween('entered_at', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($toDate)->endOfDay()
            ]);
        }

        $historyItems = $query->paginate(20);

        return view('modules.shortbook.history', compact('historyItems', 'search', 'fromDate', 'toDate'));
    }

    /**
     * Export Active Shortbook to Excel (.xlsx).
     */
    public function export(Request $request)
    {
        ShortbookService::recalculateAll('Export Sync');
        $data = $this->getExportItems($request);

        $filename = 'DAVAHOME_Shortbook_' . date('Y-m-d') . '.xlsx';

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Sr No',
                'Product Name',
                'Salt Composition',
                'Pack Size',
                'Stock Unit',
                'Rack Location',
                'Batch Number',
                'Expiry Date',
                'Current Stock',
                'Shortbook Threshold',
                'Required Qty',
                'MRP (Rs.)',
                'PTR (Rs.)',
                'Supplier',
                'Status',
            ]);

            $sr = 1;
            foreach ($data as $item) {
                $p = $item->product;
                fputcsv($file, [
                    $sr++,
                    $p->name ?? 'N/A',
                    $p->composition ?? 'Generic',
                    $p->pack_size ?? '10',
                    $p->unit ?? 'Strip',
                    $p->rack_number ?? 'General',
                    $item->batch_no,
                    $item->expiry_date ? indian_date($item->expiry_date) : 'N/A',
                    $item->current_stock,
                    $item->threshold_val,
                    $item->suggested_restock,
                    'Rs. ' . number_format($item->mrp, 2),
                    'Rs. ' . number_format($item->purchase_rate, 2),
                    $item->supplier_name,
                    $item->status,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Update Product Shortbook Threshold & Preferred Level.
     */
    public function updateThreshold(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'shortbook_threshold' => 'required|integer|min:1',
            'preferred_stock_level' => 'nullable|integer|min:1',
        ]);

        $product = Product::findOrFail($request->input('product_id'));
        $product->update([
            'shortbook_threshold' => (int) $request->input('shortbook_threshold'),
            'preferred_stock_level' => $request->filled('preferred_stock_level') ? (int) $request->input('preferred_stock_level') : null,
        ]);

        ShortbookService::recalculate($product->id, 'Threshold Config');

        return back()->with('success', "Shortbook threshold for '{$product->name}' updated to {$product->shortbook_threshold} units!");
    }

    private function getExportItems(Request $request)
    {
        $search = trim($request->input('search', ''));
        $statusFilter = $request->input('status', 'all');

        $query = ShortbookHistory::with(['product.batches'])->whereNull('fulfilled_at');

        if ($search !== '') {
            $query->whereHas('product', fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('composition', 'like', "%{$search}%"));
        }

        if ($statusFilter === 'out_of_stock') {
            $query->where('status', 'OUT OF STOCK');
        } elseif ($statusFilter === 'low_stock') {
            $query->where('status', 'LOW STOCK');
        }

        return $query->latest('entered_at')->get()->map(function ($item) {
            $product = $item->product;
            $saleableStock = $product ? $product->saleableStock() : 0;
            $threshold = (int) ($product->shortbook_threshold ?? 10);
            $preferredLevel = $product->preferred_stock_level ?? ($threshold * 2);
            $suggestedRestock = max(0, $preferredLevel - $saleableStock);

            $batch = $product ? $product->batches()
                ->where('stock_qty', '>', 0)
                ->whereDate('expiry_date', '>=', now())
                ->orderBy('expiry_date', 'asc')
                ->first() : null;

            $item->current_stock = $saleableStock;
            $item->threshold_val = $threshold;
            $item->suggested_restock = $suggestedRestock;
            $item->batch_no = $batch->batch_no ?? 'N/A';
            $item->expiry_date = $batch->expiry_date ?? null;
            $item->mrp = $batch->mrp ?? 0;
            $item->purchase_rate = $batch->purchase_rate ?? 0;
            $item->supplier_name = 'Preferred Supplier';
            return $item;
        });
    }
}
