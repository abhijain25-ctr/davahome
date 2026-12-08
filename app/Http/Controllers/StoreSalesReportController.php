<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\BillReturn;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StoreSalesReportController extends Controller
{
    /**
     * Resolve Date Range Filter Helpers.
     */
    private function resolveDateFilter(Request $request)
    {
        $period = $request->input('period', 'this_month');
        $startDate = null;
        $endDate = null;

        $now = Carbon::now();

        switch ($period) {
            case 'today':
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;
            case 'yesterday':
                $startDate = $now->copy()->subDay()->startOfDay();
                $endDate = $now->copy()->subDay()->endOfDay();
                break;
            case 'this_week':
                $startDate = $now->copy()->startOfWeek();
                $endDate = $now->copy()->endOfWeek();
                break;
            case 'this_month':
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
                break;
            case 'last_month':
                $startDate = $now->copy()->subMonth()->startOfMonth();
                $endDate = $now->copy()->subMonth()->endOfMonth();
                break;
            case 'this_year':
                $startDate = $now->copy()->startOfYear();
                $endDate = $now->copy()->endOfYear();
                break;
            case 'custom':
                if ($request->filled('start_date') && $request->filled('end_date')) {
                    $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
                    $endDate = Carbon::parse($request->input('end_date'))->endOfDay();
                } else {
                    $startDate = $now->copy()->startOfMonth();
                    $endDate = $now->copy()->endOfMonth();
                }
                break;
            default:
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
                break;
        }

        return [$startDate, $endDate, $period];
    }

    /**
     * Get List of Dynamic Stores/Outlets.
     */
    private function getStoresList()
    {
        $dbStores = Bill::select('store_name')
            ->distinct()
            ->whereNotNull('store_name')
            ->pluck('store_name')
            ->toArray();

        $defaultStores = [
            'DAVAHOME Udaipur',
            'DAVAHOME Jaipur',
            'DAVAHOME Banswara',
            'DAVAHOME Ahmedabad',
            'Central Warehouse'
        ];

        return array_values(array_unique(array_merge($defaultStores, $dbStores)));
    }

    /**
     * 1. STORE-WISE SALES REPORT
     */
    public function storeWiseSales(Request $request)
    {
        list($startDate, $endDate, $period) = $this->resolveDateFilter($request);
        $selectedStore = $request->input('store', 'ALL STORES');

        $query = Bill::with(['items', 'customer'])
            ->whereIn('status', ['Completed', 'Returned'])
            ->whereBetween('bill_date', [$startDate, $endDate]);

        if ($selectedStore !== 'ALL STORES' && !empty($selectedStore)) {
            $query->where('store_name', $selectedStore);
        }

        $bills = (clone $query)->orderBy('bill_date', 'desc')->paginate(20);

        // Calculate Summary Totals
        $allMatchingBills = (clone $query)->get();

        $totalBills = $allMatchingBills->count();
        $totalItems = 0;
        $totalQty = 0;
        $totalMrp = 0;
        $totalDiscount = $allMatchingBills->sum('discount_amount');
        $taxableSales = $allMatchingBills->sum('total_amount');
        $totalGst = $allMatchingBills->sum('gst_amount');
        $netSales = $allMatchingBills->sum('net_amount');

        foreach ($allMatchingBills as $b) {
            foreach ($b->items as $it) {
                $totalItems++;
                $totalQty += $it->quantity;
                $totalMrp += ($it->mrp * $it->quantity);
            }
        }

        // Returns Total
        $returnsQuery = BillReturn::whereBetween('created_at', [$startDate, $endDate]);
        if ($selectedStore !== 'ALL STORES' && !empty($selectedStore)) {
            $returnsQuery->whereHas('bill', function ($bq) use ($selectedStore) {
                $bq->where('store_name', $selectedStore);
            });
        }
        $totalReturns = $returnsQuery->sum('refund_amount');
        $netSalesAfterReturn = max(0, $netSales - $totalReturns);

        // Store Summary Aggregation
        $storeSummaries = $allMatchingBills->groupBy('store_name')->map(function ($storeBills, $storeName) use ($startDate, $endDate) {
            $bCount = $storeBills->count();
            $sQty = 0;
            $sMrp = 0;
            $sDisc = $storeBills->sum('discount_amount');
            $sTaxable = $storeBills->sum('total_amount');
            $sGst = $storeBills->sum('gst_amount');
            $sNet = $storeBills->sum('net_amount');

            foreach ($storeBills as $sb) {
                foreach ($sb->items as $sItem) {
                    $sQty += $sItem->quantity;
                    $sMrp += ($sItem->mrp * $sItem->quantity);
                }
            }

            $sReturns = BillReturn::whereHas('bill', function ($bq) use ($storeName) {
                $bq->where('store_name', $storeName);
            })->whereBetween('created_at', [$startDate, $endDate])->sum('refund_amount');

            return [
                'store_name' => $storeName ?: 'DAVAHOME Udaipur',
                'bills' => $bCount,
                'qty' => $sQty,
                'gross_mrp' => $sMrp,
                'discount' => $sDisc,
                'taxable' => $sTaxable,
                'gst' => $sGst,
                'returns' => $sReturns,
                'net_sales' => max(0, $sNet - $sReturns)
            ];
        })->values();

        $storesList = $this->getStoresList();

        return view('modules.reports.sales.store_wise', compact(
            'bills', 'storeSummaries', 'storesList', 'selectedStore', 'period',
            'startDate', 'endDate', 'totalBills', 'totalItems', 'totalQty',
            'totalMrp', 'totalDiscount', 'taxableSales', 'totalGst', 'netSales',
            'totalReturns', 'netSalesAfterReturn'
        ));
    }

    /**
     * 2. SALES GST / TAX REPORT
     */
    public function salesGstTax(Request $request)
    {
        list($startDate, $endDate, $period) = $this->resolveDateFilter($request);
        $selectedStore = $request->input('store', 'ALL STORES');
        $selectedGstin = $request->input('gstin');

        $query = Bill::with('items')
            ->whereIn('status', ['Completed', 'Returned'])
            ->whereBetween('bill_date', [$startDate, $endDate]);

        if ($selectedStore !== 'ALL STORES' && !empty($selectedStore)) {
            $query->where('store_name', $selectedStore);
        }

        if (!empty($selectedGstin)) {
            $query->where('gstin', 'like', "%{$selectedGstin}%");
        }

        $allBills = $query->get();

        $totalTaxable = $allBills->sum('total_amount');
        $totalGst = $allBills->sum('gst_amount');
        $totalCgst = $allBills->sum('cgst_amount') ?: ($totalGst / 2);
        $totalSgst = $allBills->sum('sgst_amount') ?: ($totalGst / 2);
        $totalIgst = $allBills->sum('igst_amount');
        $totalSales = $allBills->sum('net_amount');

        // Tax Rate Breakdown (0%, 5%, 12%, 18%, 28%)
        $billIds = $allBills->pluck('id');
        $itemsBreakdown = BillItem::whereIn('bill_id', $billIds)
            ->get()
            ->groupBy(function ($item) {
                return number_format((float)($item->gst_rate ?? 12), 2);
            })
            ->map(function ($items, $gstRate) {
                $taxable = $items->sum(function ($it) {
                    return $it->unit_price * $it->quantity;
                });
                $gstAmt = $items->sum('gst_amount');
                $cgst = $gstAmt / 2;
                $sgst = $gstAmt / 2;
                $igst = 0;

                return [
                    'gst_rate' => $gstRate . '%',
                    'taxable_value' => $taxable,
                    'cgst' => $cgst,
                    'sgst' => $sgst,
                    'igst' => $igst,
                    'total_gst' => $gstAmt
                ];
            })->values();

        // Store-wise GST Breakdown
        $storeGstBreakdown = $allBills->groupBy('store_name')->map(function ($storeBills, $storeName) {
            $first = $storeBills->first();
            $sTaxable = $storeBills->sum('total_amount');
            $sGst = $storeBills->sum('gst_amount');
            $sCgst = $storeBills->sum('cgst_amount') ?: ($sGst / 2);
            $sSgst = $storeBills->sum('sgst_amount') ?: ($sGst / 2);
            $sIgst = $storeBills->sum('igst_amount');
            $sNet = $storeBills->sum('net_amount');

            return [
                'store_name' => $storeName ?: 'DAVAHOME Udaipur',
                'gstin' => $first->gstin ?? '08AAAAA0000A1Z5',
                'state' => $first->state ?? 'Rajasthan',
                'taxable_value' => $sTaxable,
                'cgst' => $sCgst,
                'sgst' => $sSgst,
                'igst' => $sIgst,
                'total_gst' => $sGst,
                'net_sales' => $sNet
            ];
        })->values();

        $storesList = $this->getStoresList();

        return view('modules.reports.sales.gst_tax', compact(
            'allBills', 'itemsBreakdown', 'storeGstBreakdown', 'storesList',
            'selectedStore', 'selectedGstin', 'period', 'startDate', 'endDate',
            'totalTaxable', 'totalCgst', 'totalSgst', 'totalIgst', 'totalGst', 'totalSales'
        ));
    }

    /**
     * 3. STORE PERFORMANCE REPORT
     */
    public function storePerformance(Request $request)
    {
        list($startDate, $endDate, $period) = $this->resolveDateFilter($request);
        $selectedStore = $request->input('store', 'ALL STORES');

        $query = Bill::with('items')
            ->whereIn('status', ['Completed', 'Returned'])
            ->whereBetween('bill_date', [$startDate, $endDate]);

        if ($selectedStore !== 'ALL STORES' && !empty($selectedStore)) {
            $query->where('store_name', $selectedStore);
        }

        $allBills = $query->get();

        $performanceData = $allBills->groupBy('store_name')->map(function ($storeBills, $storeName) use ($startDate, $endDate) {
            $first = $storeBills->first();
            $bCount = $storeBills->count();
            $sQty = 0;
            $sGross = 0;
            $sDisc = $storeBills->sum('discount_amount');
            $sTaxable = $storeBills->sum('total_amount');
            $sGst = $storeBills->sum('gst_amount');
            $sNet = $storeBills->sum('net_amount');

            $cashAmt = $storeBills->where('payment_mode', 'Cash')->sum('net_amount');
            $upiAmt = $storeBills->where('payment_mode', 'UPI')->sum('net_amount');
            $cardAmt = $storeBills->where('payment_mode', 'Card')->sum('net_amount');
            $otherAmt = $storeBills->whereNotIn('payment_mode', ['Cash', 'UPI', 'Card'])->sum('net_amount');

            foreach ($storeBills as $sb) {
                foreach ($sb->items as $sItem) {
                    $sQty += $sItem->quantity;
                    $sGross += ($sItem->mrp * $sItem->quantity);
                }
            }

            $sReturns = BillReturn::whereHas('bill', function ($bq) use ($storeName) {
                $bq->where('store_name', $storeName);
            })->whereBetween('created_at', [$startDate, $endDate])->sum('refund_amount');

            return [
                'store_name' => $storeName ?: 'DAVAHOME Udaipur',
                'state' => $first->state ?? 'Rajasthan',
                'gstin' => $first->gstin ?? '08AAAAA0000A1Z5',
                'bills' => $bCount,
                'total_qty' => $sQty,
                'gross_sales' => $sGross,
                'discount' => $sDisc,
                'taxable_sales' => $sTaxable,
                'gst' => $sGst,
                'returns' => $sReturns,
                'net_sales' => max(0, $sNet - $sReturns),
                'cash' => $cashAmt,
                'upi' => $upiAmt,
                'card' => $cardAmt,
                'other' => $otherAmt
            ];
        })->values();

        $storesList = $this->getStoresList();

        return view('modules.reports.sales.store_performance', compact(
            'performanceData', 'storesList', 'selectedStore', 'period', 'startDate', 'endDate'
        ));
    }

    /**
     * CSV EXPORT ENGINE
     */
    public function exportCsv(Request $request)
    {
        $type = $request->input('type', 'store_wise');
        list($startDate, $endDate, $period) = $this->resolveDateFilter($request);
        $selectedStore = $request->input('store', 'ALL STORES');

        $fileName = "DAVAHOME_{$type}_Report_" . date('Y_m_d_His') . ".csv";

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$fileName}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($type, $startDate, $endDate, $selectedStore) {
            $file = fopen('php://output', 'w');

            $query = Bill::with(['items', 'customer'])
                ->whereIn('status', ['Completed', 'Returned'])
                ->whereBetween('bill_date', [$startDate, $endDate]);

            if ($selectedStore !== 'ALL STORES' && !empty($selectedStore)) {
                $query->where('store_name', $selectedStore);
            }

            $allBills = $query->get();

            if ($type === 'store_wise') {
                fputcsv($file, ['Date', 'Store', 'GSTIN', 'Invoice No', 'Customer', 'Items', 'Qty', 'MRP Value', 'Discount', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Total GST', 'Round Off', 'Net Sale', 'Payment Mode']);
                foreach ($allBills as $b) {
                    $itemCount = $b->items->count();
                    $qtyCount = $b->items->sum('quantity');
                    $mrpVal = $b->items->sum(function ($i) { return $i->mrp * $i->quantity; });
                    $cgst = $b->cgst_amount ?: ($b->gst_amount / 2);
                    $sgst = $b->sgst_amount ?: ($b->gst_amount / 2);

                    fputcsv($file, [
                        $b->bill_date,
                        $b->store_name ?: 'DAVAHOME Udaipur',
                        $b->gstin ?: '08AAAAA0000A1Z5',
                        $b->bill_no,
                        $b->customer_name,
                        $itemCount,
                        $qtyCount,
                        number_format($mrpVal, 2),
                        number_format($b->discount_amount, 2),
                        number_format($b->total_amount, 2),
                        number_format($cgst, 2),
                        number_format($sgst, 2),
                        number_format($b->igst_amount, 2),
                        number_format($b->gst_amount, 2),
                        number_format($b->round_off, 2),
                        number_format($b->net_amount, 2),
                        $b->payment_mode
                    ]);
                }
            } elseif ($type === 'gst_tax') {
                fputcsv($file, ['Store', 'GSTIN', 'State', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Total GST', 'Net Sales']);
                $grouped = $allBills->groupBy('store_name');
                foreach ($grouped as $storeName => $sBills) {
                    $f = $sBills->first();
                    $sGst = $sBills->sum('gst_amount');
                    fputcsv($file, [
                        $storeName ?: 'DAVAHOME Udaipur',
                        $f->gstin ?: '08AAAAA0000A1Z5',
                        $f->state ?: 'Rajasthan',
                        number_format($sBills->sum('total_amount'), 2),
                        number_format($sBills->sum('cgst_amount') ?: ($sGst / 2), 2),
                        number_format($sBills->sum('sgst_amount') ?: ($sGst / 2), 2),
                        number_format($sBills->sum('igst_amount'), 2),
                        number_format($sGst, 2),
                        number_format($sBills->sum('net_amount'), 2)
                    ]);
                }
            } elseif ($type === 'performance') {
                fputcsv($file, ['Store', 'State', 'GSTIN', 'Bills', 'Qty', 'Gross Sales', 'Discount', 'Taxable', 'GST', 'Net Sales']);
                $grouped = $allBills->groupBy('store_name');
                foreach ($grouped as $storeName => $sBills) {
                    $f = $sBills->first();
                    $sQty = $sBills->sum(function ($b) { return $b->items->sum('quantity'); });
                    $sGross = $sBills->sum(function ($b) { return $b->items->sum(function ($i) { return $i->mrp * $i->quantity; }); });
                    fputcsv($file, [
                        $storeName ?: 'DAVAHOME Udaipur',
                        $f->state ?: 'Rajasthan',
                        $f->gstin ?: '08AAAAA0000A1Z5',
                        $sBills->count(),
                        $sQty,
                        number_format($sGross, 2),
                        number_format($sBills->sum('discount_amount'), 2),
                        number_format($sBills->sum('total_amount'), 2),
                        number_format($sBills->sum('gst_amount'), 2),
                        number_format($sBills->sum('net_amount'), 2)
                    ]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
