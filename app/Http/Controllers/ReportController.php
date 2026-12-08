<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Top-Level Reports Overview Hub (3 Categories Only: GST, Stock, Customer).
     */
    public function index(Request $request)
    {
        return view('modules.reports.overview');
    }

    /**
     * Dedicated Inactive Customers Report View.
     */
    public function inactiveCustomers(Request $request)
    {
        $data = $this->getInactiveCustomerData($request);
        return view('modules.reports.inactive', $data);
    }

    /**
     * Export Inactive Customers Report to Excel (.xlsx).
     * Respects currently selected filter!
     */
    public function exportInactiveCustomers(Request $request)
    {
        $data = $this->getInactiveCustomerData($request);
        $customersList = $data['customersList'];
        $preset = $data['preset'];

        $filename = "Davahome_Inactive_Customers_{$preset}_" . date('Y-m-d') . '.xlsx';

        return $this->downloadCsvExcel($filename, [
            'Customer ID',
            'Customer Name',
            'Mobile Number',
            'Last Purchase Date',
            'Days Since Last Purchase',
            'Total Bills',
            'Total Purchase Value (Rs)',
            'Last Bill Number',
            'Status'
        ], $customersList->map(fn($c) => [
            $c->customer_code,
            $c->name,
            $c->phone,
            $c->last_bill_date_formatted,
            $c->days_inactive_text,
            $c->total_bills,
            number_format($c->total_purchase, 2),
            $c->last_bill_no,
            $c->status,
        ]));
    }

    /**
     * Internal helper to compute Customer Report (Inactive Customers) data from completed sales only.
     */
    private function getInactiveCustomerData(Request $request)
    {
        $preset = $request->input('preset', '1_month');
        $statusFilter = $request->input('status', 'Inactive');
        $search = $request->input('search', '');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $sortBy = $request->input('sort_by', 'last_bill_date');
        $sortOrder = $request->input('sort_order', 'asc');

        $now = Carbon::now();
        $days = 30;

        if ($preset === '2_months') $days = 60;
        elseif ($preset === '3_months') $days = 90;
        elseif ($preset === '6_months') $days = 180;
        elseif ($preset === '9_months') $days = 270;
        elseif ($preset === '12_months') $days = 365;

        $cutoffDate = $now->copy()->subDays($days);

        if ($preset === 'custom' && $fromDate && $toDate) {
            $from = Carbon::parse($fromDate)->startOfDay();
            $to = Carbon::parse($toDate)->endOfDay();
        }

        // Fetch all customers with their completed bills preloaded
        $customers = Customer::with(['bills' => function($q) {
            $q->where('status', 'Completed')->orderBy('bill_date', 'desc');
        }])->get();

        $processed = collect();
        $totalCustomers = $customers->count();
        $activeCount = 0;
        $inactiveCount = 0;
        $neverPurchasedCount = 0;

        foreach ($customers as $c) {
            // Match customer bills by customer_id or phone
            $completedBills = $c->bills;
            if ($completedBills->isEmpty()) {
                $completedBills = Bill::where('status', 'Completed')
                    ->where(function($bq) use ($c) {
                        $bq->where('customer_id', $c->id)
                          ->orWhere(function($sq) use ($c) {
                              if ($c->phone) $sq->where('customer_phone', $c->phone);
                          });
                    })
                    ->orderBy('bill_date', 'desc')
                    ->get();
            }

            if ($search) {
                $searchLower = strtolower($search);
                if (!str_contains(strtolower($c->name), $searchLower) && !str_contains(strtolower($c->phone ?? ''), $searchLower)) {
                    continue;
                }
            }

            if ($completedBills->isEmpty()) {
                $neverPurchasedCount++;
                $st = 'NEVER PURCHASED';

                $processed->push((object)[
                    'id' => $c->id,
                    'customer_code' => 'CUST-' . str_pad($c->id, 4, '0', STR_PAD_LEFT),
                    'name' => $c->name,
                    'phone' => $c->phone ?? 'N/A',
                    'last_bill_date' => null,
                    'last_bill_date_formatted' => 'Never Purchased',
                    'last_bill_no' => '--',
                    'last_bill_amount' => 0.00,
                    'days_inactive' => 999999, // Sorts to top for oldest
                    'days_inactive_text' => '—',
                    'total_bills' => 0,
                    'total_purchase' => 0.00,
                    'status' => $st,
                ]);
                continue;
            }

            $lastBill = $completedBills->first();
            $lastBillDate = Carbon::parse($lastBill->bill_date);

            $isInactive = false;

            if ($preset === 'custom' && isset($from, $to)) {
                $isInactive = !($lastBillDate->gte($from) && $lastBillDate->lte($to));
            } else {
                $isInactive = $lastBillDate->lt($cutoffDate);
            }

            if ($isInactive) {
                $inactiveCount++;
                $st = 'INACTIVE';
            } else {
                $activeCount++;
                $st = 'ACTIVE';
            }

            $daysInactive = (int)$now->diffInDays($lastBillDate);
            $totalPurchase = $completedBills->sum('net_amount');

            $processed->push((object)[
                'id' => $c->id,
                'customer_code' => 'CUST-' . str_pad($c->id, 4, '0', STR_PAD_LEFT),
                'name' => $c->name,
                'phone' => $c->phone ?? 'N/A',
                'last_bill_date' => $lastBillDate,
                'last_bill_date_formatted' => indian_date($lastBillDate),
                'last_bill_no' => $lastBill->bill_no,
                'last_bill_amount' => (float)$lastBill->net_amount,
                'days_inactive' => $daysInactive,
                'days_inactive_text' => $daysInactive . ' Days',
                'total_bills' => $completedBills->count(),
                'total_purchase' => (float)$totalPurchase,
                'status' => $st,
            ]);
        }

        // Apply Status Filter
        $filtered = $processed;
        if ($statusFilter === 'Inactive') {
            $filtered = $processed->filter(fn($i) => $i->status === 'INACTIVE' || $i->status === 'NEVER PURCHASED');
        } elseif ($statusFilter === 'Never Purchased') {
            $filtered = $processed->filter(fn($i) => $i->status === 'NEVER PURCHASED');
        } elseif ($statusFilter === 'Active') {
            $filtered = $processed->filter(fn($i) => $i->status === 'ACTIVE');
        }

        // Default Sort: Oldest last purchase first
        if ($sortBy === 'customer_name') {
            $filtered = $sortOrder === 'asc' ? $filtered->sortBy('name') : $filtered->sortByDesc('name');
        } else {
            $filtered = $sortOrder === 'asc' ? $filtered->sortByDesc('days_inactive') : $filtered->sortBy('days_inactive');
        }

        return [
            'customersList' => $filtered->values(),
            'totalCustomers' => $totalCustomers,
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
            'neverPurchasedCount' => $neverPurchasedCount,
            'preset' => $preset,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'sortBy' => $sortBy,
            'sortOrder' => $sortOrder,
        ];
    }

    /**
     * Dedicated Expiry Management Page.
     */
    public function expiryReport(Request $request)
    {
        $data = $this->getExpiryReportData($request);
        return view('modules.reports.expiry', $data);
    }

    /**
     * Export Expiry Management Report to Excel (.xlsx).
     */
    public function exportExpiryReport(Request $request)
    {
        $data = $this->getExpiryReportData($request);
        $batches = $data['batches'];

        $filename = 'DAVAHOME_Expiry_Report_' . date('Y-m-d') . '.xlsx';

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ];

        $callback = function () use ($batches) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Sr. No.',
                'Product Name',
                'Salt / Generic Composition',
                'Pack Size',
                'Rack Location',
                'Batch Number',
                'Expiry Date',
                'MRP (Rs.)',
                'PTR (Rs.)',
                'Stock Quantity',
                'Stock Value by PTR (Rs.)',
                'Stock Value by MRP (Rs.)',
                'Status',
            ]);

            $sr = 1;
            foreach ($batches as $b) {
                fputcsv($file, [
                    $sr++,
                    $b->product->name ?? 'N/A',
                    $b->product->composition ?? 'Generic',
                    $b->product->pack_size ?? '10',
                    $b->product->rack_number ?? 'General',
                    $b->batch_no,
                    indian_date($b->expiry_date),
                    'Rs. ' . number_format($b->mrp, 2),
                    'Rs. ' . number_format($b->purchase_rate, 2),
                    $b->stock_qty,
                    'Rs. ' . number_format($b->stock_qty * $b->purchase_rate, 2),
                    'Rs. ' . number_format($b->stock_qty * $b->mrp, 2),
                    $b->expiry_status,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Dedicated Current Stock Report Page.
     */
    public function stockReport(Request $request)
    {
        $data = $this->getStockReportData($request);
        return view('modules.reports.stock', $data);
    }

    /**
     * Export Current Stock Report to Excel (.xlsx).
     */
    public function exportStockReport(Request $request)
    {
        $data = $this->getStockReportData($request);
        $batches = $data['batches'];

        $filename = 'DAVAHOME_Stock_Report_' . date('Y-m-d') . '.xlsx';

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ];

        $callback = function () use ($batches) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Sr. No.',
                'Product Name',
                'Salt / Generic Composition',
                'Pack Size',
                'Rack Location',
                'Batch Number',
                'Expiry Date',
                'MRP (Rs.)',
                'PTR (Rs.)',
                'GST %',
                'Quantity in Stock',
                'Stock Value by PTR (Rs.)',
                'Stock Value by MRP (Rs.)',
                'Stock Status',
            ]);

            $sr = 1;
            foreach ($batches as $b) {
                fputcsv($file, [
                    $sr++,
                    $b->product->name ?? 'N/A',
                    $b->product->composition ?? 'Generic',
                    $b->product->pack_size ?? '10',
                    $b->product->rack_number ?? 'General',
                    $b->batch_no,
                    indian_date($b->expiry_date),
                    'Rs. ' . number_format($b->mrp, 2),
                    'Rs. ' . number_format($b->purchase_rate, 2),
                    ($b->product->gst_rate ?? 12) . '%',
                    $b->stock_qty,
                    'Rs. ' . number_format($b->stock_qty * $b->purchase_rate, 2),
                    'Rs. ' . number_format($b->stock_qty * $b->mrp, 2),
                    $b->stock_status,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getExpiryReportData(Request $request)
    {
        $now = Carbon::now();
        $status = $request->input('status', 'all');
        $preset = $request->input('preset', 'next_6_months');
        $search = trim($request->input('search', ''));

        $query = Batch::with('product')->where('stock_qty', '>', 0);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', fn($p) => $p->where('name', 'like', "%{$search}%")->orWhere('composition', 'like', "%{$search}%"))
                  ->orWhere('batch_no', 'like', "%{$search}%");
            });
        }

        $allBatches = $query->orderBy('expiry_date', 'asc')->get();

        $processedBatches = $allBatches->map(function ($b) use ($now) {
            $expDate = Carbon::parse($b->expiry_date);
            if ($expDate->lt($now)) {
                $b->expiry_status = 'EXPIRED';
            } elseif ($expDate->lte($now->copy()->addMonths(6))) {
                $b->expiry_status = 'NEAR EXPIRY';
            } else {
                $b->expiry_status = 'ACTIVE';
            }
            return $b;
        });

        // Compute Admin Financial Summaries
        $nearExpiryBatches = $processedBatches->filter(fn($b) => $b->expiry_status === 'NEAR EXPIRY');
        $expiredBatches = $processedBatches->filter(fn($b) => $b->expiry_status === 'EXPIRED');

        $nearExpiryCount = $nearExpiryBatches->count();
        $nearExpiryPtrVal = $nearExpiryBatches->sum(fn($b) => $b->stock_qty * $b->purchase_rate);
        $nearExpiryMrpVal = $nearExpiryBatches->sum(fn($b) => $b->stock_qty * $b->mrp);

        $expiredCount = $expiredBatches->count();
        $expiredPtrVal = $expiredBatches->sum(fn($b) => $b->stock_qty * $b->purchase_rate);
        $expiredMrpVal = $expiredBatches->sum(fn($b) => $b->stock_qty * $b->mrp);

        $totalExpiringUnits = $nearExpiryBatches->sum('stock_qty') + $expiredBatches->sum('stock_qty');

        // Apply Status Filter
        if ($status === 'near_expiry') {
            $filteredBatches = $processedBatches->filter(fn($b) => $b->expiry_status === 'NEAR EXPIRY');
        } elseif ($status === 'expired') {
            $filteredBatches = $processedBatches->filter(fn($b) => $b->expiry_status === 'EXPIRED');
        } elseif ($status === 'expiring') {
            $filteredBatches = $processedBatches->filter(fn($b) => in_array($b->expiry_status, ['NEAR EXPIRY', 'EXPIRED']));
        } else {
            $filteredBatches = $processedBatches;
        }

        return [
            'batches' => $filteredBatches,
            'status' => $status,
            'preset' => $preset,
            'search' => $search,
            'nearExpiryCount' => $nearExpiryCount,
            'nearExpiryPtrVal' => $nearExpiryPtrVal,
            'nearExpiryMrpVal' => $nearExpiryMrpVal,
            'expiredCount' => $expiredCount,
            'expiredPtrVal' => $expiredPtrVal,
            'expiredMrpVal' => $expiredMrpVal,
            'totalExpiringUnits' => $totalExpiringUnits,
        ];
    }

    private function getStockReportData(Request $request)
    {
        $now = Carbon::now();
        $status = $request->input('status', 'all');
        $expiryFilter = $request->input('expiry_filter', 'all');
        $search = trim($request->input('search', ''));
        $includeZero = $request->boolean('include_zero_stock', false);

        $query = Batch::with('product.company');

        if (!$includeZero) {
            $query->where('stock_qty', '>', 0);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', fn($p) => $p->where('name', 'like', "%{$search}%")
                  ->orWhere('composition', 'like', "%{$search}%")
                  ->orWhere('rack_number', 'like', "%{$search}%"))
                  ->orWhere('batch_no', 'like', "%{$search}%");
            });
        }

        $allBatches = $query->orderBy('expiry_date', 'asc')->get();

        $processedBatches = $allBatches->map(function ($b) use ($now) {
            $expDate = Carbon::parse($b->expiry_date);
            if ($b->stock_qty <= 0) {
                $b->stock_status = 'Out of Stock';
            } elseif ($expDate->lt($now)) {
                $b->stock_status = 'Expired';
            } elseif ($expDate->lte($now->copy()->addMonths(6))) {
                $b->stock_status = 'Near Expiry';
            } elseif ($b->stock_qty <= ($b->product->min_stock_level ?? 5)) {
                $b->stock_status = 'Low Stock';
            } else {
                $b->stock_status = 'In Stock';
            }
            return $b;
        });

        // Apply Status Filter
        if ($status === 'in_stock') {
            $processedBatches = $processedBatches->filter(fn($b) => $b->stock_status === 'In Stock');
        } elseif ($status === 'low_stock') {
            $processedBatches = $processedBatches->filter(fn($b) => $b->stock_status === 'Low Stock');
        } elseif ($status === 'near_expiry') {
            $processedBatches = $processedBatches->filter(fn($b) => $b->stock_status === 'Near Expiry');
        } elseif ($status === 'expired') {
            $processedBatches = $processedBatches->filter(fn($b) => $b->stock_status === 'Expired');
        } elseif ($status === 'out_of_stock') {
            $processedBatches = $processedBatches->filter(fn($b) => $b->stock_status === 'Out of Stock');
        }

        // Apply Expiry Date Filter
        if ($expiryFilter === 'next_1_month') {
            $processedBatches = $processedBatches->filter(fn($b) => Carbon::parse($b->expiry_date)->between($now, $now->copy()->addMonth()));
        } elseif ($expiryFilter === 'next_3_months') {
            $processedBatches = $processedBatches->filter(fn($b) => Carbon::parse($b->expiry_date)->between($now, $now->copy()->addMonths(3)));
        } elseif ($expiryFilter === 'next_6_months') {
            $processedBatches = $processedBatches->filter(fn($b) => Carbon::parse($b->expiry_date)->between($now, $now->copy()->addMonths(6)));
        }

        return [
            'batches' => $processedBatches,
            'status' => $status,
            'expiryFilter' => $expiryFilter,
            'search' => $search,
            'includeZero' => $includeZero,
            'totalStockValPtr' => $processedBatches->sum(fn($b) => $b->stock_qty * $b->purchase_rate),
            'totalStockValMrp' => $processedBatches->sum(fn($b) => $b->stock_qty * $b->mrp),
        ];
    }

    /**
     * Day Wise Sales & Tax Collection Summary.
     */
    public function dayWiseSummary(Request $request)
    {
        $startDate = $request->input('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        $dailySummary = Bill::where('status', 'Completed')
            ->whereBetween('bill_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('DATE(bill_date) as date, COUNT(*) as total_bills, SUM(total_amount) as gross_amount, SUM(discount_amount) as discount, SUM(gst_amount) as gst_amount, SUM(net_amount) as net_amount')
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();

        return view('modules.reports.generic_gst', [
            'title' => 'Day Wise Sales & Tax Summary',
            'reportCode' => 'DAY_WISE',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dailySummary' => $dailySummary,
        ]);
    }

    /**
     * GSTR-3B Summary Return Statement.
     */
    public function gstr3bReport(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

        $completedBills = Bill::where('status', 'Completed')
            ->whereBetween('bill_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->get();

        $grossTaxable = $completedBills->sum('total_amount') - $completedBills->sum('discount_amount');
        $outputGst = $completedBills->sum('gst_amount');
        $cgst = $outputGst / 2;
        $sgst = $outputGst / 2;

        return view('modules.reports.generic_gst', [
            'title' => 'GSTR-3B Summary Return Statement',
            'reportCode' => 'GSTR3B',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'grossTaxable' => $grossTaxable,
            'outputGst' => $outputGst,
            'cgst' => $cgst,
            'sgst' => $sgst,
            'totalBills' => $completedBills->count(),
        ]);
    }

    /**
     * GSTR-1 Outward Supplies Details.
     */
    public function gstr1Report(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

        $bills = Bill::where('status', 'Completed')
            ->whereBetween('bill_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->latest()
            ->get();

        return view('modules.reports.generic_gst', [
            'title' => 'GSTR-1 Outward Supplies Report',
            'reportCode' => 'GSTR1',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'bills' => $bills,
        ]);
    }

    /**
     * GSTR-2A Auto-Drafted Inward Statement.
     */
    public function gstr2aReport(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

        $purchases = \DB::table('purchases')
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->latest()
            ->get();

        return view('modules.reports.generic_gst', [
            'title' => 'GSTR-2A Auto-Drafted Inward Supplies Statement',
            'reportCode' => 'GSTR2A',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'purchases' => $purchases,
        ]);
    }

    /**
     * GSTR-2B Static Auto-Drafted ITC Statement.
     */
    public function gstr2bReport(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

        $purchases = \DB::table('purchases')
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->latest()
            ->get();

        return view('modules.reports.generic_gst', [
            'title' => 'GSTR-2B Static Auto-Drafted ITC Statement',
            'reportCode' => 'GSTR2B',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'purchases' => $purchases,
        ]);
    }

    /**
     * HSN Wise GST Tax Slab Summary Report.
     */
    public function hsnGstReport(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

        $hsnSummary = \DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->join('products', 'bill_items.product_id', '=', 'products.id')
            ->where('bills.status', 'Completed')
            ->whereBetween('bills.bill_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('products.hsn_code, products.name as product_name, SUM(bill_items.quantity) as total_qty, SUM(bill_items.total_amount) as total_value, bill_items.gst_rate')
            ->groupBy('products.hsn_code', 'products.name', 'bill_items.gst_rate')
            ->get();

        return view('modules.reports.generic_gst', [
            'title' => 'HSN Wise GST Summary Report',
            'reportCode' => 'HSN_GST',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'hsnSummary' => $hsnSummary,
        ]);
    }

    /**
     * Composition GST Scheme Statement (CMP-08).
     */
    public function compositionGstReport(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

        $turnover = Bill::where('status', 'Completed')
            ->whereBetween('bill_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->sum('net_amount');

        $compositionTax = $turnover * 0.01; // 1% Composition Scheme Rate

        return view('modules.reports.generic_gst', [
            'title' => 'Composition GST Report (CMP-08)',
            'reportCode' => 'COMPOSITION',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'turnover' => $turnover,
            'compositionTax' => $compositionTax,
        ]);
    }

    /**
     * Outward Counter Sales Register & Tax Liability Report.
     */
    public function salesRegisterReport(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

        $bills = Bill::with(['items.product', 'creator'])
            ->where('status', 'Completed')
            ->whereBetween('bill_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->latest()
            ->get();

        $grossSales = $bills->sum('total_amount');
        $totalDiscount = $bills->sum('discount_amount');
        $totalGst = $bills->sum('gst_amount');
        $netSales = $bills->sum('net_amount');

        return view('modules.reports.generic_gst', [
            'title' => 'Outward Sales Register & GST Tax Liability Statement',
            'reportCode' => 'SALES_REGISTER',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'bills' => $bills,
            'grossSales' => $grossSales,
            'totalDiscount' => $totalDiscount,
            'totalGst' => $totalGst,
            'netSales' => $netSales,
        ]);
    }

    /**
     * GST Reports Directory Landing Hub (11 Report Cards Grid).
     */
    public function gstHub(Request $request)
    {
        $type = $request->input('type', 'sales');

        $bills = Bill::with(['items.product', 'creator'])
                     ->where('status', 'Completed')
                     ->latest()
                     ->paginate(15);

        $returnsList = \DB::table('bill_returns')->latest()->get();

        $grossSalesAmount = Bill::where('status', 'Completed')->sum('net_amount');
        $grossGstAmount = Bill::where('status', 'Completed')->sum('gst_amount');

        $totalReturnRefund = $returnsList->sum('refund_amount');
        $totalReturnGstCredit = $totalReturnRefund > 0 ? ($totalReturnRefund * 0.1071) : 0;

        $netSalesAmount = max(0, $grossSalesAmount - $totalReturnRefund);
        $netGstTaxLiability = max(0, $grossGstAmount - $totalReturnGstCredit);

        $lowStockProducts = Product::with('batches')
                                   ->get()
                                   ->filter(function ($p) {
                                       return $p->totalStock() <= $p->min_stock_level;
                                   });

        $expiringBatches = Batch::with('product')
                               ->whereDate('expiry_date', '<=', now()->addDays(60))
                               ->orderBy('expiry_date', 'asc')
                               ->get();

        $logs = ActivityLog::latest()->paginate(20);

        return view('modules.reports.index', compact(
            'bills', 
            'returnsList', 
            'grossSalesAmount', 
            'grossGstAmount', 
            'totalReturnRefund', 
            'totalReturnGstCredit', 
            'netSalesAmount', 
            'netGstTaxLiability', 
            'lowStockProducts', 
            'expiringBatches', 
            'logs', 
            'type'
        ));
    }

    /**
     * Customer Reports Directory Landing Hub (Extensible Architecture).
     */
    public function customerHub(Request $request)
    {
        $customerReports = [
            [
                'title' => 'INACTIVE CUSTOMERS',
                'subtitle' => 'Customers with no completed purchase for the selected period.',
                'badge' => 'REACTIVATION',
                'badge_class' => 'bg-warning text-dark',
                'icon' => 'bi-person-x-fill',
                'icon_class' => 'bg-warning-subtle text-dark',
                'route' => route('reports.inactive-customers'),
            ]
        ];

        return view('modules.reports.customer_hub', [
            'customerReports' => $customerReports,
        ]);
    }

    // -------------------------------------------------------------------------
    // DEDICATED STOCK REPORTS MODULE & EXCEL EXPORT HANDLERS
    // -------------------------------------------------------------------------

    /**
     * Stock Reports Landing Hub (4 Cards: Expiry, Non-Moving, Fast-Moving, Complete Stock).
     */
    public function stockHub(Request $request)
    {
        return view('modules.reports.stock_hub');
    }

    /**
     * Stock Expiry Report View.
     */
    public function stockExpiryReport(Request $request)
    {
        $data = $this->getExpiryReportQuery($request);
        return view('modules.reports.stock_expiry', $data);
    }

    /**
     * Export Stock Expiry Report to Excel (.xlsx).
     */
    public function exportStockExpiry(Request $request)
    {
        $data = $this->getExpiryReportQuery($request);
        $items = $data['items'];
        $filename = 'Davahome_Expiry_Report_' . date('Y-m-d') . '.xlsx';

        return $this->downloadCsvExcel($filename, [
            'Product Code', 'Product Name', 'Composition', 'Pack', 'Batch No', 'Location', 'Mfg Date', 'Expiry Date', 'MRP (Rs)', 'Sale Rate (Rs)', 'Available Qty', 'Stock Value (Rs)', 'Status'
        ], $items->map(fn($item) => [
            $item->product_code,
            $item->product_name,
            $item->composition,
            $item->pack_size,
            $item->batch_no,
            $item->location,
            $item->mfg_date,
            $item->expiry_date,
            number_format($item->mrp, 2),
            number_format($item->sale_rate, 2),
            $item->stock_qty,
            number_format($item->stock_value, 2),
            $item->status,
        ]));
    }

    private function getExpiryReportQuery(Request $request)
    {
        $expiryStatus = $request->input('expiry_status', 'All');
        $search = $request->input('search', '');
        $today = Carbon::today();

        $query = Batch::with('product')->orderBy('expiry_date', 'asc');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('batch_no', 'like', "%{$search}%")
                  ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('product_code', 'like', "%{$search}%"));
            });
        }

        $batches = $query->get();

        $processed = $batches->map(function($b) use ($today) {
            $expDate = Carbon::parse($b->expiry_date);
            $status = 'SAFE';
            if ($expDate->lt($today)) {
                $status = 'EXPIRED';
            } elseif ($expDate->lte($today->copy()->addMonths(6))) {
                $status = 'EXPIRING SOON';
            }

            return (object)[
                'id' => $b->id,
                'product_code' => $b->product->product_code ?? 'PRD-' . $b->product_id,
                'product_name' => $b->product->name ?? 'Unknown',
                'composition' => $b->product->composition ?? '--',
                'pack_size' => $b->product->pack_size ?? '1s',
                'batch_no' => $b->batch_no,
                'location' => $b->rack_number ?? 'Rack A-1',
                'mfg_date' => $b->mfg_date ? indian_date($b->mfg_date) : '--',
                'expiry_date' => indian_date($b->expiry_date),
                'raw_expiry' => $b->expiry_date,
                'mrp' => (float)$b->mrp,
                'sale_rate' => (float)($b->unit_price ?? $b->mrp),
                'stock_qty' => (int)$b->stock_qty,
                'stock_value' => (float)($b->stock_qty * ($b->unit_price ?? $b->mrp)),
                'status' => $status,
            ];
        });

        if ($expiryStatus === 'Expired') {
            $processed = $processed->filter(fn($i) => $i->status === 'EXPIRED');
        } elseif ($expiryStatus === '1_month') {
            $processed = $processed->filter(fn($i) => Carbon::parse($i->raw_expiry)->between($today, $today->copy()->addMonth()));
        } elseif ($expiryStatus === '3_months') {
            $processed = $processed->filter(fn($i) => Carbon::parse($i->raw_expiry)->between($today, $today->copy()->addMonths(3)));
        } elseif ($expiryStatus === '6_months') {
            $processed = $processed->filter(fn($i) => Carbon::parse($i->raw_expiry)->between($today, $today->copy()->addMonths(6)));
        } elseif ($expiryStatus === '12_months') {
            $processed = $processed->filter(fn($i) => Carbon::parse($i->raw_expiry)->between($today, $today->copy()->addMonths(12)));
        }

        return [
            'items' => $processed,
            'expiryStatus' => $expiryStatus,
            'search' => $search,
        ];
    }

    /**
     * Non-Moving Stock Report View.
     */
    public function nonMovingStockReport(Request $request)
    {
        $data = $this->getNonMovingStockQuery($request);
        return view('modules.reports.stock_non_moving', $data);
    }

    /**
     * Export Non-Moving Stock Report to Excel (.xlsx).
     */
    public function exportNonMovingStock(Request $request)
    {
        $data = $this->getNonMovingStockQuery($request);
        $items = $data['items'];
        $period = $data['period'];
        $filename = "Davahome_Non_Moving_{$period}_" . date('Y-m-d') . '.xlsx';

        return $this->downloadCsvExcel($filename, [
            'Product Code', 'Product Name', 'Composition', 'Pack', 'Batch No', 'Last Sale Date', 'Days Since Last Sale', 'Available Qty', 'Sale Rate (Rs)', 'Stock Value (Rs)'
        ], $items->map(fn($item) => [
            $item->product_code,
            $item->product_name,
            $item->composition,
            $item->pack_size,
            $item->batch_no,
            $item->last_sale_date,
            $item->days_since_sale . ' days',
            $item->stock_qty,
            number_format($item->sale_rate, 2),
            number_format($item->stock_value, 2),
        ]));
    }

    private function getNonMovingStockQuery(Request $request)
    {
        $period = $request->input('period', '1_month');
        $search = $request->input('search', '');
        $today = Carbon::today();

        $days = 30;
        if ($period === '2_months') $days = 60;
        elseif ($period === '3_months') $days = 90;
        elseif ($period === '6_months') $days = 180;
        elseif ($period === '9_months') $days = 270;
        elseif ($period === '12_months') $days = 365;

        $cutoffDate = $today->copy()->subDays($days);

        $batches = Batch::with('product')->where('stock_qty', '>', 0)->get();

        $processed = collect();

        foreach ($batches as $b) {
            if ($search && !str_contains(strtolower($b->product->name ?? ''), strtolower($search)) && !str_contains(strtolower($b->batch_no), strtolower($search))) {
                continue;
            }

            $lastSale = \DB::table('bill_items')
                ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
                ->where('bills.status', 'Completed')
                ->where('bill_items.product_id', $b->product_id)
                ->where('bill_items.batch_no', $b->batch_no)
                ->orderBy('bills.bill_date', 'desc')
                ->first();

            $lastSaleDate = $lastSale ? Carbon::parse($lastSale->bill_date) : null;

            // Product is non-moving if it has NO sales or last sale was before cutoff date
            if (!$lastSaleDate || $lastSaleDate->lt($cutoffDate)) {
                $daysInactive = $lastSaleDate ? (int)$today->diffInDays($lastSaleDate) : (int)$today->diffInDays(Carbon::parse($b->created_at ?? $today));

                $processed->push((object)[
                    'product_code' => $b->product->product_code ?? 'PRD-' . $b->product_id,
                    'product_name' => $b->product->name ?? 'Unknown',
                    'composition' => $b->product->composition ?? '--',
                    'pack_size' => $b->product->pack_size ?? '1s',
                    'batch_no' => $b->batch_no,
                    'last_sale_date' => $lastSaleDate ? indian_date($lastSaleDate) : 'Never Sold',
                    'days_since_sale' => $daysInactive,
                    'stock_qty' => (int)$b->stock_qty,
                    'sale_rate' => (float)($b->unit_price ?? $b->mrp),
                    'stock_value' => (float)($b->stock_qty * ($b->unit_price ?? $b->mrp)),
                ]);
            }
        }

        return [
            'items' => $processed->sortByDesc('days_since_sale'),
            'period' => $period,
            'search' => $search,
        ];
    }

    /**
     * Fast-Moving Stock Report View.
     */
    public function fastMovingStockReport(Request $request)
    {
        $data = $this->getFastMovingStockQuery($request);
        return view('modules.reports.stock_fast_moving', $data);
    }

    /**
     * Export Fast-Moving Stock Report to Excel (.xlsx).
     */
    public function exportFastMovingStock(Request $request)
    {
        $data = $this->getFastMovingStockQuery($request);
        $items = $data['items'];
        $period = $data['period'];
        $filename = "Davahome_Fast_Moving_{$period}_" . date('Y-m-d') . '.xlsx';

        return $this->downloadCsvExcel($filename, [
            'Rank', 'Product Code', 'Product Name', 'Composition', 'Pack', 'Units Sold', 'Bills Sold', 'Last Sale Date', 'Current Stock', 'Sale Rate (Rs)', 'Stock Value (Rs)'
        ], $items->map(fn($item, $idx) => [
            $idx + 1,
            $item->product_code,
            $item->product_name,
            $item->composition,
            $item->pack_size,
            $item->units_sold,
            $item->bills_sold,
            $item->last_sale_date,
            $item->current_stock,
            number_format($item->sale_rate, 2),
            number_format($item->stock_value, 2),
        ]));
    }

    private function getFastMovingStockQuery(Request $request)
    {
        $period = $request->input('period', '1_month');
        $top = $request->input('top', '25');
        $search = $request->input('search', '');
        $today = Carbon::today();

        $days = 30;
        if ($period === '7_days') $days = 7;
        elseif ($period === '15_days') $days = 15;
        elseif ($period === '2_months') $days = 60;
        elseif ($period === '3_months') $days = 90;
        elseif ($period === '6_months') $days = 180;
        elseif ($period === '12_months') $days = 365;

        $startDate = $today->copy()->subDays($days);

        $salesQuery = \DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->join('products', 'bill_items.product_id', '=', 'products.id')
            ->where('bills.status', 'Completed')
            ->whereBetween('bills.bill_date', [$startDate->format('Y-m-d') . ' 00:00:00', $today->format('Y-m-d') . ' 23:59:59'])
            ->selectRaw('products.id as product_id, products.product_code, products.name as product_name, products.composition, products.pack_size, SUM(bill_items.quantity) as units_sold, COUNT(DISTINCT bills.id) as bills_sold, MAX(bills.bill_date) as last_sale_date')
            ->groupBy('products.id', 'products.product_code', 'products.name', 'products.composition', 'products.pack_size')
            ->orderBy('units_sold', 'desc');

        if ($search) {
            $salesQuery->where('products.name', 'like', "%{$search}%");
        }

        $results = $salesQuery->get();

        if ($top !== 'all' && is_numeric($top)) {
            $results = $results->take((int)$top);
        }

        $items = $results->map(function($r) {
            $p = Product::with('batches')->find($r->product_id);
            $currStock = $p ? $p->totalStock() : 0;
            $saleRate = $p && $p->batches->first() ? (float)$p->batches->first()->unit_price : 0;

            return (object)[
                'product_code' => $r->product_code ?? 'PRD-' . $r->product_id,
                'product_name' => $r->product_name,
                'composition' => $r->composition ?? '--',
                'pack_size' => $r->pack_size ?? '1s',
                'units_sold' => (int)$r->units_sold,
                'bills_sold' => (int)$r->bills_sold,
                'last_sale_date' => indian_date($r->last_sale_date),
                'current_stock' => $currStock,
                'sale_rate' => $saleRate,
                'stock_value' => $currStock * $saleRate,
            ];
        });

        return [
            'items' => $items,
            'period' => $period,
            'top' => $top,
            'search' => $search,
        ];
    }

    /**
     * Complete Available Stock Report View.
     */
    public function availableStockReport(Request $request)
    {
        $data = $this->getAvailableStockQuery($request);
        return view('modules.reports.stock_available', $data);
    }

    /**
     * Export Complete Available Stock Report to Excel (.xlsx).
     */
    public function exportAvailableStock(Request $request)
    {
        $data = $this->getAvailableStockQuery($request);
        $items = $data['items'];
        $filename = 'Davahome_Available_Stock_' . date('Y-m-d') . '.xlsx';

        return $this->downloadCsvExcel($filename, [
            'Product Code', 'Product Name', 'Composition', 'Pack', 'Batch No', 'Location', 'Expiry Date', 'MRP (Rs)', 'Sale Rate (Rs)', 'Available Qty', 'Stock Value (Rs)', 'Status'
        ], $items->map(fn($item) => [
            $item->product_code,
            $item->product_name,
            $item->composition,
            $item->pack_size,
            $item->batch_no,
            $item->location,
            $item->expiry_date,
            number_format($item->mrp, 2),
            number_format($item->sale_rate, 2),
            $item->stock_qty,
            number_format($item->stock_value, 2),
            $item->status,
        ]));
    }

    private function getAvailableStockQuery(Request $request)
    {
        $viewMode = $request->input('view_mode', 'By Batch');
        $status = $request->input('status', 'All');
        $search = $request->input('search', '');
        $includeZero = $request->boolean('include_zero', false);
        $today = Carbon::today();

        $query = Batch::with('product');

        if (!$includeZero) {
            $query->where('stock_qty', '>', 0);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('batch_no', 'like', "%{$search}%")
                  ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('product_code', 'like', "%{$search}%"));
            });
        }

        $batches = $query->orderBy('expiry_date', 'asc')->get();

        $processed = $batches->map(function($b) use ($today) {
            $expDate = Carbon::parse($b->expiry_date);
            $st = 'Available';
            if ($expDate->lt($today)) {
                $st = 'Expired';
            } elseif ($expDate->lte($today->copy()->addMonths(3))) {
                $st = 'Near Expiry';
            } elseif ($b->stock_qty <= ($b->product->min_stock_level ?? 10)) {
                $st = 'Low Stock';
            }

            return (object)[
                'product_code' => $b->product->product_code ?? 'PRD-' . $b->product_id,
                'product_name' => $b->product->name ?? 'Unknown',
                'composition' => $b->product->composition ?? '--',
                'pack_size' => $b->product->pack_size ?? '1s',
                'batch_no' => $b->batch_no,
                'location' => $b->rack_number ?? 'Rack A-1',
                'expiry_date' => indian_date($b->expiry_date),
                'mrp' => (float)$b->mrp,
                'sale_rate' => (float)($b->unit_price ?? $b->mrp),
                'stock_qty' => (int)$b->stock_qty,
                'stock_value' => (float)($b->stock_qty * ($b->unit_price ?? $b->mrp)),
                'status' => $st,
            ];
        });

        if ($status === 'Low Stock') {
            $processed = $processed->filter(fn($i) => $i->status === 'Low Stock');
        } elseif ($status === 'Near Expiry') {
            $processed = $processed->filter(fn($i) => $i->status === 'Near Expiry');
        } elseif ($status === 'Available') {
            $processed = $processed->filter(fn($i) => $i->status === 'Available');
        }

        return [
            'items' => $processed,
            'viewMode' => $viewMode,
            'status' => $status,
            'search' => $search,
            'includeZero' => $includeZero,
            'totalStockQty' => $processed->sum('stock_qty'),
            'totalStockVal' => $processed->sum('stock_value'),
        ];
    }

    /**
     * Generic Export Handler for GST Reports.
     */
    public function exportGstReport(Request $request)
    {
        $reportCode = $request->input('report_code', 'GSTR1');
        $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

        $filename = "Davahome_{$reportCode}_Report_" . date('Y-m-d') . '.xlsx';

        if ($reportCode === 'DAY_WISE') {
            $rows = Bill::where('status', 'Completed')
                ->whereBetween('bill_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                ->selectRaw('DATE(bill_date) as date, COUNT(*) as total_bills, SUM(total_amount) as gross_amount, SUM(discount_amount) as discount, SUM(gst_amount) as gst_amount, SUM(net_amount) as net_amount')
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->get();

            return $this->downloadCsvExcel($filename, ['Date', 'Total Bills', 'Gross Sales (Rs)', 'Discount (Rs)', 'GST Collected (Rs)', 'Net Revenue (Rs)'], $rows->map(fn($r) => [
                indian_date($r->date), $r->total_bills, number_format($r->gross_amount, 2), number_format($r->discount, 2), number_format($r->gst_amount, 2), number_format($r->net_amount, 2)
            ]));
        }

        if ($reportCode === 'HSN_GST') {
            $rows = \DB::table('bill_items')
                ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
                ->join('products', 'bill_items.product_id', '=', 'products.id')
                ->where('bills.status', 'Completed')
                ->whereBetween('bills.bill_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                ->selectRaw('products.hsn_code, products.name as product_name, SUM(bill_items.quantity) as total_qty, SUM(bill_items.total_amount) as total_value, bill_items.gst_rate')
                ->groupBy('products.hsn_code', 'products.name', 'bill_items.gst_rate')
                ->get();

            return $this->downloadCsvExcel($filename, ['HSN Code', 'Product Item', 'GST Rate (%)', 'Sold Units', 'Taxable Amount (Rs)'], $rows->map(fn($r) => [
                $r->hsn_code ?? 'N/A', $r->product_name, $r->gst_rate . '%', $r->total_qty, number_format($r->total_value, 2)
            ]));
        }

        // Default Bills Export
        $bills = Bill::where('status', 'Completed')
            ->whereBetween('bill_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->latest()
            ->get();

        return $this->downloadCsvExcel($filename, ['Bill No', 'Customer Name', 'Bill Date', 'Gross Total (Rs)', 'Discount (Rs)', 'GST Tax (Rs)', 'Net Amount (Rs)', 'Payment Mode'], $bills->map(fn($b) => [
            $b->bill_no, $b->customer_name, indian_date($b->bill_date, true), number_format($b->total_amount, 2), number_format($b->discount_amount, 2), number_format($b->gst_amount, 2), number_format($b->net_amount, 2), $b->payment_mode
        ]));
    }

    /**
     * Dedicated Stock Audit Report View.
     */
    public function stockAuditReport(Request $request)
    {
        $data = $this->getStockAuditData($request);
        return view('modules.reports.stock_audit', $data);
    }

    /**
     * Export Stock Audit Report to Excel (.xlsx).
     */
    public function exportStockAudit(Request $request)
    {
        $data = $this->getStockAuditData($request, true);
        $items = $data['allItems'];
        $filename = 'Davahome_Stock_Audit_' . date('Y-m-d') . '.xlsx';

        return $this->downloadCsvExcel($filename, [
            'Sr No', 'SKU ID', 'Product Name', 'Brand Name', 'Salt / Composition', 'Pack Size', 'Batch No', 'Expiry Date', 'Location', 'MRP (Rs)', 'Stock (Units & Strips)', 'D.Price (Rs)', 'Total Sale Value (Rs)'
        ], $items->map(fn($item, $idx) => [
            $idx + 1,
            $item->product_code,
            $item->product_name,
            $item->brand_name,
            $item->composition,
            $item->pack_size,
            $item->batch_no,
            $item->expiry_date,
            $item->location,
            number_format($item->mrp, 2),
            $item->formatted_stock,
            number_format($item->d_price, 2),
            number_format($item->total_sale_value, 2),
        ]));
    }

    private function getStockAuditData(Request $request, bool $all = false)
    {
        $search = trim($request->input('search', $request->input('q', '')));
        $today = Carbon::today();

        $query = Batch::with(['product.company'])
            ->where('stock_qty', '>', 0);

        if ($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('batch_no', 'like', "%{$search}%")
                  ->orWhereHas('product', function($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%")
                        ->orWhere('product_code', 'like', "%{$search}%")
                        ->orWhere('composition', 'like', "%{$search}%")
                        ->orWhere('rack_number', 'like', "%{$search}%")
                        ->orWhereHas('company', fn($cq) => $cq->where('name', 'like', "%{$search}%"));
                  });
            });
        }

        $allBatches = $query->orderBy('expiry_date', 'asc')->get();

        $mapBatch = function($b) use ($today) {
            $product = $b->product;
            $packSizeRaw = $product->pack_size ?? '1s';
            $unitsPerPack = $product->units_per_pack ?? 10;
            $stockQty = (int) $b->stock_qty;

            // Unit conversion calculation
            $parsed = $this->parseStockUnits($packSizeRaw, $stockQty, $unitsPerPack);

            // D.Price per unit calculation
            $batchPrice = (float)($b->selling_price ?? $b->unit_price ?? $b->mrp);
            $multiplier = $parsed['multiplier'];
            
            $dPrice = $multiplier > 1 ? round($batchPrice / $multiplier, 2) : $batchPrice;
            $totalSaleValue = round($parsed['unitStock'] * $dPrice, 2);

            return (object)[
                'id' => $b->id,
                'product_code' => $product->product_code ?? ('PRD-' . $product->id),
                'product_name' => $product->name ?? 'Unknown Product',
                'brand_name' => $product->company->name ?? ($product->brand ?? '—'),
                'composition' => $product->composition ?? '—',
                'pack_size' => $packSizeRaw,
                'batch_no' => $b->batch_no,
                'expiry_date' => indian_date($b->expiry_date),
                'location' => $product->rack_number ?? $b->rack_number ?? '—',
                'mrp' => (float)$b->mrp,
                'd_price' => $dPrice,
                'strip_stock' => $stockQty,
                'unit_stock' => $parsed['unitStock'],
                'unit_label' => $parsed['unitLabel'],
                'strip_label' => $parsed['stripLabel'],
                'formatted_stock' => $parsed['formattedStock'],
                'short_stock' => $parsed['shortStock'],
                'total_sale_value' => $totalSaleValue,
            ];
        };

        $allItems = $allBatches->map($mapBatch);

        // Stats summary
        $totalBatchesCount = $allItems->count();
        $totalConvertedUnits = $allItems->sum('unit_stock');
        $totalSaleValueSum = $allItems->sum('total_sale_value');

        return [
            'search' => $search,
            'allItems' => $allItems,
            'totalBatchesCount' => $totalBatchesCount,
            'totalConvertedUnits' => $totalConvertedUnits,
            'totalSaleValueSum' => $totalSaleValueSum,
        ];
    }

    private function parseStockUnits(string $packSizeRaw, int $stockQty, int $productUnitsPerPack = 10): array
    {
        $packStr = strtolower(trim($packSizeRaw));
        $packStr = str_replace(['×', '*'], 'x', $packStr);

        $multiplier = 1;

        if (preg_match('/(\d+)\s*x\s*(\d+)/i', $packStr, $m)) {
            $multiplier = (int)$m[1] * (int)$m[2];
        } elseif (preg_match('/^(\d+)$/', $packStr, $m)) {
            $multiplier = (int)$m[1];
        } elseif (preg_match('/(\d+)\s*(tablets?|capsules?|tabs?|caps?|pills?|units?|sachets?|softgels?|caplets?)/i', $packStr, $m)) {
            $multiplier = (int)$m[1];
        } elseif ($productUnitsPerPack > 0) {
            $multiplier = (int)$productUnitsPerPack;
        }

        if ($multiplier <= 0) {
            $multiplier = 1;
        }

        $unitLabel = 'Units';
        $stripLabel = 'Packs';

        if (preg_match('/(capsule|caps)/i', $packStr)) {
            $unitLabel = 'Capsules';
            $stripLabel = 'Strips';
        } elseif (preg_match('/(softgel)/i', $packStr)) {
            $unitLabel = 'Softgels';
            $stripLabel = 'Strips';
        } elseif (preg_match('/(tablet|tab|caplet|pill)/i', $packStr)) {
            $unitLabel = 'Tablets';
            $stripLabel = 'Strips';
        } elseif (preg_match('/(bottle|ml)/i', $packStr)) {
            $unitLabel = 'Bottles';
            $stripLabel = 'Packs';
        } elseif (preg_match('/(vial)/i', $packStr)) {
            $unitLabel = 'Vials';
            $stripLabel = 'Packs';
        } elseif (preg_match('/(tube|gm|gram|cream|gel|ointment)/i', $packStr)) {
            $unitLabel = 'Tubes';
            $stripLabel = 'Packs';
        } elseif (preg_match('/(sachet)/i', $packStr)) {
            $unitLabel = 'Sachets';
            $stripLabel = 'Packs';
        } else {
            if ($multiplier > 1) {
                $unitLabel = 'Tablets';
                $stripLabel = 'Strips';
            }
        }

        if ($multiplier > 1) {
            $unitStock = $stockQty * $multiplier;
            $formattedStock = number_format($unitStock) . ' ' . $unitLabel . ' (' . number_format($stockQty) . ' ' . $stripLabel . ')';
            $shortStock = number_format($unitStock) . ' ' . $unitLabel . '<br><small class="text-muted">(' . number_format($stockQty) . ' ' . $stripLabel . ')</small>';
        } else {
            $unitStock = $stockQty;
            $formattedStock = number_format($stockQty) . ' ' . $unitLabel;
            $shortStock = number_format($stockQty) . ' ' . $unitLabel;
        }

        return [
            'multiplier' => $multiplier,
            'unitStock' => $unitStock,
            'unitLabel' => $unitLabel,
            'stripLabel' => $stripLabel,
            'formattedStock' => $formattedStock,
            'shortStock' => $shortStock,
        ];
    }

    /**
     * Streamlined Excel/CSV File Generation Helper with UTF-8 BOM.
     */
    private function downloadCsvExcel($filename, array $headers, $rows)
    {
        $responseHeaders = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ];

        $callback = function () use ($headers, $rows) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // UTF-8 BOM for Microsoft Excel

            fputcsv($file, $headers);

            foreach ($rows as $row) {
                fputcsv($file, is_array($row) ? $row : (array)$row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $responseHeaders);
    }

    /**
     * Statutory Schedule H / H1 Regulatory Register Report
     * GET /reports/schedule-h1
     */
    public function scheduleH1Report(Request $request)
    {
        $fromDate = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $toDate = $request->input('to_date', Carbon::now()->endOfDay()->format('Y-m-d'));
        $scheduleFilter = $request->input('schedule', 'All');
        $search = trim($request->input('search', ''));

        $query = \App\Models\BillItem::with(['bill.customer', 'product', 'batch'])
            ->whereHas('bill', function ($bq) use ($fromDate, $toDate) {
                $bq->whereIn('status', ['Completed', 'Partially Returned'])
                   ->whereBetween('bill_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
            })
            ->whereHas('product', function ($pq) use ($scheduleFilter) {
                if ($scheduleFilter !== 'All') {
                    $pq->where('schedule', $scheduleFilter);
                } else {
                    $pq->whereIn('schedule', ['H', 'H1', 'X']);
                }
            });

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', fn($p) => $p->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('bill', fn($b) => $b->where('bill_no', 'like', "%{$search}%")->orWhere('customer_name', 'like', "%{$search}%")->orWhere('doctor_name', 'like', "%{$search}%"));
            });
        }

        $items = $query->latest('id')->paginate(20)->withQueryString();

        return view('modules.reports.schedule_h1', compact('items', 'fromDate', 'toDate', 'scheduleFilter', 'search'));
    }

    /**
     * Export Schedule H / H1 Regulatory Register to CSV/Excel
     * GET /reports/schedule-h1/export
     */
    public function exportScheduleH1Csv(Request $request)
    {
        $fromDate = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $toDate = $request->input('to_date', Carbon::now()->endOfDay()->format('Y-m-d'));
        $scheduleFilter = $request->input('schedule', 'All');

        $query = \App\Models\BillItem::with(['bill.customer', 'product', 'batch'])
            ->whereHas('bill', function ($bq) use ($fromDate, $toDate) {
                $bq->whereIn('status', ['Completed', 'Partially Returned'])
                   ->whereBetween('bill_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
            })
            ->whereHas('product', function ($pq) use ($scheduleFilter) {
                if ($scheduleFilter !== 'All') {
                    $pq->where('schedule', $scheduleFilter);
                } else {
                    $pq->whereIn('schedule', ['H', 'H1', 'X']);
                }
            })->latest('id');

        $items = $query->get();
        $filename = "Schedule_H1_Register_{$fromDate}_to_{$toDate}.xlsx";

        $rows = $items->map(function ($item) {
            return [
                $item->bill ? Carbon::parse($item->bill->bill_date)->format('d/m/Y h:i A') : '',
                $item->bill ? $item->bill->bill_no : '',
                $item->bill ? $item->bill->customer_name : 'Walk-in',
                $item->bill ? $item->bill->customer_phone : '',
                $item->bill ? $item->bill->doctor_name : 'Ref. Doctor',
                $item->product ? $item->product->name : '',
                $item->product ? ($item->product->schedule ?? 'H') : 'H',
                $item->batch_no,
                $item->expiry_date ? Carbon::parse($item->expiry_date)->format('m/Y') : '',
                $item->quantity,
                $item->unit_price,
                $item->total_amount,
                $item->bill ? $item->bill->store_name : '',
            ];
        });

        return $this->downloadCsvExcel($filename, [
            'Invoice Date', 'Invoice No', 'Patient Name', 'Mobile Number', 'Prescribing Doctor',
            'Medicine Name', 'Schedule', 'Batch No', 'Expiry Date', 'Qty Sold', 'Unit Price', 'Total Amount', 'Store Name'
        ], $rows);
    }

    /**
     * Customer Segmentation Report (Groups & Tags Sales & Metrics Summary).
     */
    public function customerSegmentation(Request $request)
    {
        $startDate = $request->filled('start_date') ? Carbon::parse($request->input('start_date'))->startOfDay() : null;
        $endDate = $request->filled('end_date') ? Carbon::parse($request->input('end_date'))->endOfDay() : null;

        // 1. Groups Breakdown
        $groups = \App\Models\CustomerGroup::with('customers')->get()->map(function ($g) use ($startDate, $endDate) {
            $customerPhones = $g->customers->pluck('phone')->filter()->toArray();
            
            $billsQuery = Bill::whereIn('customer_phone', $customerPhones)->where('status', 'Completed');
            if ($startDate && $endDate) {
                $billsQuery->whereBetween('bill_date', [$startDate, $endDate]);
            }

            $totalSales = (float) $billsQuery->sum('net_amount');
            $lastBill = Bill::whereIn('customer_phone', $customerPhones)->where('status', 'Completed')->latest('bill_date')->first();
            $lastPurchaseDate = $lastBill ? indian_date($lastBill->bill_date) : '-';

            $totalOutstanding = 0.0;
            if (class_exists('\App\Models\CustomerLedger')) {
                $totalOutstanding = (float) \App\Models\CustomerLedger::whereIn('customer_id', $g->customers->pluck('id'))->sum('balance');
            }

            return [
                'type' => 'Group',
                'id' => $g->id,
                'name' => $g->name,
                'status' => $g->status,
                'total_customers' => $g->customers->count(),
                'active_customers' => $g->customers->where('status', 'active')->count(),
                'total_sales' => $totalSales,
                'total_outstanding' => $totalOutstanding,
                'last_purchase_date' => $lastPurchaseDate,
            ];
        });

        // 2. Tags Breakdown
        $tags = \App\Models\CustomerTag::with('customers')->get()->map(function ($t) use ($startDate, $endDate) {
            $customerPhones = $t->customers->pluck('phone')->filter()->toArray();

            $billsQuery = Bill::whereIn('customer_phone', $customerPhones)->where('status', 'Completed');
            if ($startDate && $endDate) {
                $billsQuery->whereBetween('bill_date', [$startDate, $endDate]);
            }

            $totalSales = (float) $billsQuery->sum('net_amount');
            $lastBill = Bill::whereIn('customer_phone', $customerPhones)->where('status', 'Completed')->latest('bill_date')->first();
            $lastPurchaseDate = $lastBill ? indian_date($lastBill->bill_date) : '-';

            $totalOutstanding = 0.0;
            if (class_exists('\App\Models\CustomerLedger')) {
                $totalOutstanding = (float) \App\Models\CustomerLedger::whereIn('customer_id', $t->customers->pluck('id'))->sum('balance');
            }

            return [
                'type' => 'Tag',
                'id' => $t->id,
                'name' => $t->name,
                'status' => $t->status,
                'total_customers' => $t->customers->count(),
                'active_customers' => $t->customers->where('status', 'active')->count(),
                'total_sales' => $totalSales,
                'total_outstanding' => $totalOutstanding,
                'last_purchase_date' => $lastPurchaseDate,
            ];
        });

        $segmentationData = $groups->concat($tags);

        return view('modules.reports.customer_segmentation', compact('segmentationData', 'startDate', 'endDate'));
    }
}
