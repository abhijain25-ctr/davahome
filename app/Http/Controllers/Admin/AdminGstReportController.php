<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminReturn;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\BillReturn;
use App\Models\Outlet;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

class AdminGstReportController extends Controller
{
    /**
     * Helper to resolve outlet scope & server-side authorization
     */
    protected function resolveOutletScope(Request $request)
    {
        $outlets = Outlet::orderBy('store_code')->get();
        $selectedOutletId = $request->input('outlet_id', 'all');
        $selectedOutlet = null;

        if ($selectedOutletId !== 'all' && $selectedOutletId !== '' && $selectedOutletId !== null) {
            $selectedOutlet = $outlets->firstWhere('id', (int) $selectedOutletId);
            if (!$selectedOutlet) {
                $selectedOutletId = 'all';
            }
        } else {
            $selectedOutletId = 'all';
        }

        return [$outlets, $selectedOutlet, $selectedOutletId];
    }

    /**
     * Helper to resolve date filter period
     */
    protected function resolveDateFilter(Request $request)
    {
        $period = $request->input('period', 'this_month');
        $now = Carbon::now('Asia/Kolkata');

        switch ($period) {
            case 'today':
                $fromDate = $now->copy()->startOfDay()->format('Y-m-d');
                $toDate = $now->copy()->endOfDay()->format('Y-m-d');
                break;
            case 'yesterday':
                $fromDate = $now->copy()->subDay()->startOfDay()->format('Y-m-d');
                $toDate = $now->copy()->subDay()->endOfDay()->format('Y-m-d');
                break;
            case 'this_week':
                $fromDate = $now->copy()->startOfWeek()->format('Y-m-d');
                $toDate = $now->copy()->endOfWeek()->format('Y-m-d');
                break;
            case 'this_month':
                $fromDate = $now->copy()->startOfMonth()->format('Y-m-d');
                $toDate = $now->copy()->endOfMonth()->format('Y-m-d');
                break;
            case 'last_month':
                $fromDate = $now->copy()->subMonth()->startOfMonth()->format('Y-m-d');
                $toDate = $now->copy()->subMonth()->endOfMonth()->format('Y-m-d');
                break;
            case 'this_quarter':
                $fromDate = $now->copy()->startOfQuarter()->format('Y-m-d');
                $toDate = $now->copy()->endOfQuarter()->format('Y-m-d');
                break;
            case 'this_year':
                $fromDate = $now->copy()->startOfYear()->format('Y-m-d');
                $toDate = $now->copy()->endOfYear()->format('Y-m-d');
                break;
            case 'custom':
                $fromDate = $request->input('from_date', $now->copy()->startOfMonth()->format('Y-m-d'));
                $toDate = $request->input('to_date', $now->copy()->endOfDay()->format('Y-m-d'));
                break;
            default:
                $fromDate = $now->copy()->startOfMonth()->format('Y-m-d');
                $toDate = $now->copy()->endOfMonth()->format('Y-m-d');
                $period = 'this_month';
                break;
        }

        if ($request->filled('from_date') && $request->filled('to_date') && $period !== 'custom') {
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
        }

        return [$fromDate, $toDate, $period];
    }

    /**
     * Centralized Tax Calculation Engine for Summary Metrics
     */
    protected function getGstSummaryData($outletId, $fromDate, $toDate)
    {
        // 1. OUTWARD SALES GST
        $salesQuery = Bill::whereIn('status', ['Completed', 'Returned'])
            ->whereBetween('bill_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);

        if ($outletId !== 'all') {
            $salesQuery->where('store_id', $outletId);
        }

        $grossSales = (float) $salesQuery->sum('total_amount');
        $salesDiscount = (float) $salesQuery->sum('discount_amount');
        $salesTaxable = (float) $salesQuery->sum('taxable_amount');
        $salesCgst = (float) $salesQuery->sum('cgst_amount');
        $salesSgst = (float) $salesQuery->sum('sgst_amount');
        $salesIgst = (float) $salesQuery->sum('igst_amount');
        $salesGstTotal = (float) $salesQuery->sum('gst_amount');
        $netSalesTotal = (float) $salesQuery->sum('net_amount');

        // Customer Sales Returns Adjustment
        $salesReturnQuery = BillReturn::whereBetween('return_date', [$fromDate, $toDate]);
        if ($outletId !== 'all') {
            $salesReturnQuery->where('outlet_id', $outletId);
        }
        $salesReturnTaxable = (float) $salesReturnQuery->sum('subtotal_amount');
        $salesReturnGst = (float) $salesReturnQuery->sum('gst_amount');
        $salesReturnTotal = (float) $salesReturnQuery->sum('total_amount');

        $netTaxableSales = max(0, $salesTaxable - $salesReturnTaxable);
        $netOutputGst = max(0, $salesGstTotal - $salesReturnGst);

        // 2. INWARD PURCHASES GST
        $purchaseQuery = Purchase::where('status', 'POSTED')
            ->whereBetween('invoice_date', [$fromDate, $toDate]);

        if ($outletId !== 'all') {
            $purchaseQuery->where(function($q) use ($outletId) {
                $q->where('receiving_location', $outletId);
            });
        }

        $purchaseTaxable = (float) $purchaseQuery->sum('taxable_amount');
        $purchaseCgst = (float) $purchaseQuery->sum('cgst_amount');
        $purchaseSgst = (float) $purchaseQuery->sum('sgst_amount');
        $purchaseIgst = (float) $purchaseQuery->sum('igst_amount');
        $purchaseGstTotal = (float) $purchaseQuery->sum('gst_amount');
        $netPurchaseTotal = (float) $purchaseQuery->sum('net_amount');

        // Supplier Purchase Returns Adjustment
        $supplierReturnQuery = AdminReturn::where('return_type', 'SUPPLIER_RETURN')
            ->where('status', 'APPROVED')
            ->whereBetween('return_date', [$fromDate, $toDate]);
        if ($outletId !== 'all') {
            $supplierReturnQuery->where('outlet_id', $outletId);
        }
        $supplierReturnTaxable = (float) $supplierReturnQuery->sum('taxable_amount');
        $supplierReturnGst = (float) $supplierReturnQuery->sum('tax_amount');
        $supplierReturnTotal = (float) $supplierReturnQuery->sum('total_amount');

        $netTaxablePurchase = max(0, $purchaseTaxable - $supplierReturnTaxable);
        $netInputGst = max(0, $purchaseGstTotal - $supplierReturnGst);

        // 3. NET GST POSITION
        $netGstPosition = $netOutputGst - $netInputGst;

        // 4. RATE-WISE SUMMARY BREAKDOWN
        $rateBreakdown = [];
        $rates = [0.00, 5.00, 12.00, 18.00, 28.00];

        foreach ($rates as $r) {
            // Sales items
            $biQuery = BillItem::whereHas('bill', function($q) use ($outletId, $fromDate, $toDate) {
                $q->whereIn('status', ['Completed', 'Returned'])
                  ->whereBetween('bill_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
                if ($outletId !== 'all') {
                    $q->where('store_id', $outletId);
                }
            })->where('gst_rate', $r);

            $rTaxable = (float) $biQuery->sum('taxable_amount');
            $rGst = (float) $biQuery->sum('gst_amount');

            if ($rTaxable > 0 || $rGst > 0) {
                $rateBreakdown[] = [
                    'rate' => $r,
                    'taxable' => $rTaxable,
                    'cgst' => round($rGst / 2, 2),
                    'sgst' => round($rGst / 2, 2),
                    'igst' => 0,
                    'total_gst' => $rGst,
                ];
            }
        }

        return compact(
            'grossSales', 'salesDiscount', 'salesTaxable', 'salesCgst', 'salesSgst', 'salesIgst', 'salesGstTotal', 'netSalesTotal',
            'salesReturnTaxable', 'salesReturnGst', 'salesReturnTotal', 'netTaxableSales', 'netOutputGst',
            'purchaseTaxable', 'purchaseCgst', 'purchaseSgst', 'purchaseIgst', 'purchaseGstTotal', 'netPurchaseTotal',
            'supplierReturnTaxable', 'supplierReturnGst', 'supplierReturnTotal', 'netTaxablePurchase', 'netInputGst',
            'netGstPosition', 'rateBreakdown'
        );
    }

    /**
     * Admin GST Reports Landing Hub Directory
     */
    public function index(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $summary = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);

        // Dynamic Outlet-Wise Summary for "All Outlets" mode
        $outletSummaries = [];
        if ($selectedOutletId === 'all') {
            foreach ($outlets as $o) {
                $oSum = $this->getGstSummaryData($o->id, $fromDate, $toDate);
                $outletSummaries[] = [
                    'outlet' => $o,
                    'summary' => $oSum,
                ];
            }
        }

        return view('modules.admin_gst.index', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId',
            'fromDate', 'toDate', 'period',
            'summary', 'outletSummaries'
        ));
    }

    /**
     * 1. Purchase Register
     */
    public function purchaseRegister(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $query = Purchase::with(['supplier'])
            ->where('status', 'POSTED')
            ->whereBetween('invoice_date', [$fromDate, $toDate])
            ->orderBy('invoice_date', 'desc');

        if ($selectedOutletId !== 'all') {
            $query->where('receiving_location', $selectedOutletId);
        }

        $purchases = $query->paginate(20)->withQueryString();
        $summary = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);

        return view('modules.admin_gst.purchase_register', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId', 'fromDate', 'toDate', 'period', 'purchases', 'summary'
        ));
    }

    /**
     * 2. Purchase Bills
     */
    public function purchaseBills(Request $request)
    {
        return $this->purchaseRegister($request);
    }

    /**
     * 3. Sales Register
     */
    public function salesRegister(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $query = Bill::with(['customer'])
            ->whereIn('status', ['Completed', 'Returned'])
            ->whereBetween('bill_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
            ->orderBy('bill_date', 'desc');

        if ($selectedOutletId !== 'all') {
            $query->where('store_id', $selectedOutletId);
        }

        $bills = $query->paginate(20)->withQueryString();
        $summary = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);

        return view('modules.admin_gst.sales_register', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId', 'fromDate', 'toDate', 'period', 'bills', 'summary'
        ));
    }

    /**
     * 4. Sales Bills
     */
    public function salesBills(Request $request)
    {
        return $this->salesRegister($request);
    }

    /**
     * 5. Day-Wise Summary
     */
    public function dayWise(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        // Aggregate sales and purchases grouped by date
        $salesByDate = Bill::select(
            DB::raw('DATE(bill_date) as date_str'),
            DB::raw('SUM(taxable_amount) as sales_taxable'),
            DB::raw('SUM(gst_amount) as output_gst')
        )->whereIn('status', ['Completed', 'Returned'])
         ->whereBetween('bill_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);

        if ($selectedOutletId !== 'all') {
            $salesByDate->where('store_id', $selectedOutletId);
        }
        $salesRows = $salesByDate->groupBy('date_str')->get()->keyBy('date_str');

        $purchasesByDate = Purchase::select(
            DB::raw('invoice_date as date_str'),
            DB::raw('SUM(taxable_amount) as purchase_taxable'),
            DB::raw('SUM(gst_amount) as input_gst')
        )->where('status', 'POSTED')
         ->whereBetween('invoice_date', [$fromDate, $toDate]);

        if ($selectedOutletId !== 'all') {
            $purchasesByDate->where('receiving_location', $selectedOutletId);
        }
        $purchaseRows = $purchasesByDate->groupBy('date_str')->get()->keyBy('date_str');

        // Combine all unique dates
        $allDates = array_unique(array_merge($salesRows->keys()->toArray(), $purchaseRows->keys()->toArray()));
        rsort($allDates);

        $dailySummary = [];
        foreach ($allDates as $d) {
            $s = $salesRows->get($d);
            $p = $purchaseRows->get($d);

            $sTaxable = $s ? (float) $s->sales_taxable : 0;
            $outGst = $s ? (float) $s->output_gst : 0;
            $pTaxable = $p ? (float) $p->purchase_taxable : 0;
            $inGst = $p ? (float) $p->input_gst : 0;

            $dailySummary[] = [
                'date' => $d,
                'sales_taxable' => $sTaxable,
                'output_gst' => $outGst,
                'purchase_taxable' => $pTaxable,
                'input_gst' => $inGst,
                'net_tax' => $outGst - $inGst,
            ];
        }

        $summary = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);

        return view('modules.admin_gst.day_wise', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId', 'fromDate', 'toDate', 'period', 'dailySummary', 'summary'
        ));
    }

    /**
     * 6. GSTR-3B Statutory Summary
     */
    public function gstr3b(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $summary = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);

        return view('modules.admin_gst.gstr3b', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId', 'fromDate', 'toDate', 'period', 'summary'
        ));
    }

    /**
     * 7. GSTR-1 Outward Supplies
     */
    public function gstr1(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $bills = Bill::with(['customer', 'items'])
            ->whereIn('status', ['Completed', 'Returned'])
            ->whereBetween('bill_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);

        if ($selectedOutletId !== 'all') {
            $bills->where('store_id', $selectedOutletId);
        }
        $billList = $bills->orderBy('bill_date', 'desc')->paginate(20)->withQueryString();

        $summary = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);

        return view('modules.admin_gst.gstr1', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId', 'fromDate', 'toDate', 'period', 'billList', 'summary'
        ));
    }

    /**
     * 8. GSTR-2A Inward Purchases
     */
    public function gstr2a(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $purchases = Purchase::with(['supplier'])
            ->where('status', 'POSTED')
            ->whereBetween('invoice_date', [$fromDate, $toDate]);

        if ($selectedOutletId !== 'all') {
            $purchases->where('receiving_location', $selectedOutletId);
        }
        $purchaseList = $purchases->orderBy('invoice_date', 'desc')->paginate(20)->withQueryString();

        $summary = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);

        return view('modules.admin_gst.gstr2a', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId', 'fromDate', 'toDate', 'period', 'purchaseList', 'summary'
        ));
    }

    /**
     * 9. HSN-Wise GST Report
     */
    public function hsn(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $hsnData = BillItem::select(
            'products.hsn_code',
            'products.name as product_name',
            'bill_items.gst_rate',
            DB::raw('SUM(bill_items.quantity) as total_qty'),
            DB::raw('SUM(bill_items.taxable_amount) as taxable_val'),
            DB::raw('SUM(bill_items.gst_amount) as gst_val'),
            DB::raw('SUM(bill_items.total_amount) as total_val')
        )
        ->join('products', 'bill_items.product_id', '=', 'products.id')
        ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
        ->whereIn('bills.status', ['Completed', 'Returned'])
        ->whereBetween('bills.bill_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);

        if ($selectedOutletId !== 'all') {
            $hsnData->where('bills.store_id', $selectedOutletId);
        }

        $hsnList = $hsnData->groupBy('products.hsn_code', 'products.name', 'bill_items.gst_rate')
            ->orderBy('taxable_val', 'desc')
            ->paginate(20)->withQueryString();

        $summary = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);

        return view('modules.admin_gst.hsn', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId', 'fromDate', 'toDate', 'period', 'hsnList', 'summary'
        ));
    }

    /**
     * 10. Composition GST Report
     */
    public function composition(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $summary = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);

        return view('modules.admin_gst.composition', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId', 'fromDate', 'toDate', 'period', 'summary'
        ));
    }

    /**
     * 11. GSTR-2B Inward Reconciliation
     */
    public function gstr2b(Request $request)
    {
        return $this->gstr2a($request);
    }

    /**
     * Outlet-Wise Summary Report View
     */
    public function outletSummary(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $outletSummaries = [];
        foreach ($outlets as $o) {
            $oSum = $this->getGstSummaryData($o->id, $fromDate, $toDate);
            $outletSummaries[] = [
                'outlet' => $o,
                'summary' => $oSum,
            ];
        }

        $summary = $this->getGstSummaryData('all', $fromDate, $toDate);

        return view('modules.admin_gst.outlet_summary', compact(
            'outlets', 'selectedOutlet', 'selectedOutletId', 'fromDate', 'toDate', 'period', 'outletSummaries', 'summary'
        ));
    }

    /**
     * Export Filtered GST Report to CSV
     */
    public function exportCsv(Request $request)
    {
        list($outlets, $selectedOutlet, $selectedOutletId) = $this->resolveOutletScope($request);
        list($fromDate, $toDate, $period) = $this->resolveDateFilter($request);

        $reportType = $request->input('report_type', 'summary');
        $scopeName = $selectedOutlet ? $selectedOutlet->store_name : 'All_Outlets';
        $filename = "DAVAHOME_GST_{$reportType}_{$scopeName}_{$fromDate}_to_{$toDate}.csv";

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($reportType, $selectedOutletId, $fromDate, $toDate) {
            $file = fopen('php://output', 'w');

            if ($reportType === 'sales') {
                fputcsv($file, ['Bill No', 'Date', 'Customer', 'Store Name', 'GSTIN', 'Taxable Amount', 'CGST', 'SGST', 'IGST', 'Total GST', 'Net Amount']);
                $bills = Bill::whereIn('status', ['Completed', 'Returned'])
                    ->whereBetween('bill_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
                if ($selectedOutletId !== 'all') {
                    $bills->where('store_id', $selectedOutletId);
                }
                foreach ($bills->cursor() as $b) {
                    fputcsv($file, [
                        $b->bill_no,
                        $b->bill_date,
                        $b->customer_name,
                        $b->store_name,
                        $b->gstin ?: 'N/A',
                        number_format($b->taxable_amount, 2, '.', ''),
                        number_format($b->cgst_amount, 2, '.', ''),
                        number_format($b->sgst_amount, 2, '.', ''),
                        number_format($b->igst_amount, 2, '.', ''),
                        number_format($b->gst_amount, 2, '.', ''),
                        number_format($b->net_amount, 2, '.', ''),
                    ]);
                }
            } elseif ($reportType === 'purchase') {
                fputcsv($file, ['Purchase No', 'Invoice No', 'Date', 'Supplier', 'GSTIN', 'Taxable Amount', 'CGST', 'SGST', 'IGST', 'Total GST', 'Net Purchase']);
                $purchases = Purchase::with('supplier')
                    ->where('status', 'POSTED')
                    ->whereBetween('invoice_date', [$fromDate, $toDate]);
                if ($selectedOutletId !== 'all') {
                    $purchases->where('receiving_location', $selectedOutletId);
                }
                foreach ($purchases->cursor() as $p) {
                    fputcsv($file, [
                        $p->purchase_no,
                        $p->invoice_no,
                        $p->invoice_date,
                        $p->supplier ? $p->supplier->name : 'N/A',
                        $p->supplier ? $p->supplier->gstin : 'N/A',
                        number_format($p->taxable_amount, 2, '.', ''),
                        number_format($p->cgst_amount, 2, '.', ''),
                        number_format($p->sgst_amount, 2, '.', ''),
                        number_format($p->igst_amount, 2, '.', ''),
                        number_format($p->gst_amount, 2, '.', ''),
                        number_format($p->net_amount, 2, '.', ''),
                    ]);
                }
            } else {
                // Summary Overview Export
                $sum = $this->getGstSummaryData($selectedOutletId, $fromDate, $toDate);
                fputcsv($file, ['Metric', 'Amount (INR)']);
                fputcsv($file, ['Gross Sales', number_format($sum['grossSales'], 2, '.', '')]);
                fputcsv($file, ['Sales Discount', number_format($sum['salesDiscount'], 2, '.', '')]);
                fputcsv($file, ['Taxable Sales', number_format($sum['salesTaxable'], 2, '.', '')]);
                fputcsv($file, ['Sales Returns Taxable', number_format($sum['salesReturnTaxable'], 2, '.', '')]);
                fputcsv($file, ['Net Taxable Sales', number_format($sum['netTaxableSales'], 2, '.', '')]);
                fputcsv($file, ['Output GST', number_format($sum['netOutputGst'], 2, '.', '')]);
                fputcsv($file, ['Purchase Taxable', number_format($sum['purchaseTaxable'], 2, '.', '')]);
                fputcsv($file, ['Supplier Returns Taxable', number_format($sum['supplierReturnTaxable'], 2, '.', '')]);
                fputcsv($file, ['Net Taxable Purchase', number_format($sum['netTaxablePurchase'], 2, '.', '')]);
                fputcsv($file, ['Input GST', number_format($sum['netInputGst'], 2, '.', '')]);
                fputcsv($file, ['Net GST Position (Payable/Credit)', number_format($sum['netGstPosition'], 2, '.', '')]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
