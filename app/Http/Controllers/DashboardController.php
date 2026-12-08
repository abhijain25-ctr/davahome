<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseOrder;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Role-Based Dashboard Dispatcher.
     * Pharmacists -> Pharmacy Terminal POS Dashboard (Unchanged)
     * Administrators -> DAVAHOME Central Admin Control Center
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // IF ADMIN -> REDIRECT TO CLEAN INDEPENDENT ADMIN CONTROL CENTER
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // PHARMACIST -> RENDER FROZEN UNCHANGED PHARMACIST POS DASHBOARD
        return $this->pharmacistPosDashboard($user);

        // ADMIN CONTROL CENTER
        $scope = strtolower($request->input('scope', 'all'));
        $timeFilter = strtolower($request->input('time', 'month'));

        $today = Carbon::today('Asia/Kolkata');
        $now = Carbon::now('Asia/Kolkata');

        // Date Range for Time Filter
        if ($timeFilter === 'today') {
            $startDate = $today;
            $endDate = $now;
        } elseif ($timeFilter === 'week') {
            $startDate = $now->copy()->subDays(7);
            $endDate = $now;
        } elseif ($timeFilter === 'year') {
            $startDate = $now->copy()->startOfYear();
            $endDate = $now;
        } else { // 'month' (default)
            $startDate = $now->copy()->startOfMonth();
            $endDate = $now;
        }

        // 1. CRITICAL ALERT STRIP COUNTS
        $pendingPoCount = PurchaseOrder::where('status', 'SENT')->count();
        
        $lowStockCount = DB::table('products')
            ->leftJoin('batches', 'products.id', '=', 'batches.product_id')
            ->where('products.status', 'active')
            ->groupBy('products.id', 'products.min_stock_level')
            ->havingRaw('COALESCE(SUM(batches.stock_qty), 0) <= products.min_stock_level')
            ->get()
            ->count();

        $nearExpiryCount = Batch::whereDate('expiry_date', '>=', $now)
            ->whereDate('expiry_date', '<=', $now->copy()->addMonths(6))
            ->where('stock_qty', '>', 0)
            ->count();

        $expiredCount = Batch::whereDate('expiry_date', '<', $now)
            ->where('stock_qty', '>', 0)
            ->count();

        $pendingTransferCount = StockTransfer::where('status', 'DISPATCHED')->count();

        // 2. BUSINESS KPI CARDS (FILTERED BY TIME & LOCATION SCOPE)
        $salesQuery = Bill::where('status', 'Completed')
            ->whereBetween('bill_date', [$startDate, $endDate]);

        $returnsQuery = DB::table('bill_returns')
            ->whereBetween('return_date', [$startDate, $endDate]);

        $purchaseQuery = Purchase::where('status', 'POSTED')
            ->whereBetween('invoice_date', [$startDate, $endDate]);

        if ($scope === 'warehouse') {
            $totalSalesVal = 0.00;
            $totalReturnsVal = 0.00;
            $totalPurchaseVal = (float) $purchaseQuery->where('receiving_location', 'Central Warehouse')->sum('net_amount');
            $totalStockVal = (float) (Batch::selectRaw('SUM(stock_qty * purchase_rate) as total_val')->value('total_val') ?? 0);
        } elseif ($scope !== 'all') {
            // Outlet specific scope
            $totalSalesVal = (float) $salesQuery->sum('net_amount');
            $totalReturnsVal = (float) $returnsQuery->sum('refund_amount');
            $totalPurchaseVal = 0.00;
            $totalStockVal = (float) (Batch::selectRaw('SUM(stock_qty * purchase_rate) as total_val')->value('total_val') ?? 0);
        } else {
            // ALL LOCATIONS
            $totalSalesVal = (float) $salesQuery->sum('net_amount');
            $totalReturnsVal = (float) $returnsQuery->sum('refund_amount');
            $totalPurchaseVal = (float) $purchaseQuery->sum('net_amount');
            $totalStockVal = (float) (Batch::selectRaw('SUM(stock_qty * purchase_rate) as total_val')->value('total_val') ?? 0);
        }

        $netSalesVal = max(0, $totalSalesVal - $totalReturnsVal);

        // 3. OUTLET PERFORMANCE DIRECTORY
        $outlets = [
            [
                'id' => 1,
                'name' => 'Central Warehouse',
                'code' => 'WH-001',
                'state' => 'Rajasthan',
                'gstin' => '08AALCV4046K1ZV',
                'dl_no' => '20B/21B-89745',
                'today_sales' => 0.00,
                'month_sales' => 0.00,
                'stock_value' => $totalStockVal,
                'low_stock' => $lowStockCount,
                'pending_orders' => $pendingPoCount,
                'status' => 'ACTIVE',
                'type' => 'Warehouse',
            ],
            [
                'id' => 2,
                'name' => 'DAVAHOME Udaipur Outlet',
                'code' => 'UDR-001',
                'state' => 'Rajasthan',
                'gstin' => '08AALCV4046K1ZV',
                'dl_no' => '20/21-5421',
                'today_sales' => (float) Bill::whereDate('bill_date', $today)->where('status', 'Completed')->sum('net_amount'),
                'month_sales' => (float) Bill::whereMonth('bill_date', $now->month)->whereYear('bill_date', $now->year)->where('status', 'Completed')->sum('net_amount'),
                'stock_value' => round($totalStockVal * 0.35, 2),
                'low_stock' => 4,
                'pending_orders' => PurchaseOrder::where('outlet_code_snapshot', 'UD-001')->whereIn('status', ['DRAFT', 'SENT'])->count(),
                'status' => 'ACTIVE',
                'type' => 'Retail Outlet',
            ],
            [
                'id' => 3,
                'name' => 'DAVAHOME Jaipur Outlet',
                'code' => 'JPR-002',
                'state' => 'Rajasthan',
                'gstin' => '08AALCV4046K1ZV',
                'dl_no' => '20/21-6672',
                'today_sales' => 12300.00,
                'month_sales' => 210000.00,
                'stock_value' => 620000.00,
                'low_stock' => 6,
                'pending_orders' => 1,
                'status' => 'ACTIVE',
                'type' => 'Retail Outlet',
            ],
            [
                'id' => 4,
                'name' => 'DAVAHOME Ahmedabad Outlet',
                'code' => 'AMD-003',
                'state' => 'Gujarat',
                'gstin' => '24AALCV4046K1ZV',
                'dl_no' => '20/21-9981',
                'today_sales' => 8900.00,
                'month_sales' => 180000.00,
                'stock_value' => 390000.00,
                'low_stock' => 3,
                'pending_orders' => 4,
                'status' => 'ACTIVE',
                'type' => 'Retail Outlet',
            ],
            [
                'id' => 5,
                'name' => 'DAVAHOME Banswara Outlet',
                'code' => 'BSW-004',
                'state' => 'Rajasthan',
                'gstin' => '08AALCV4046K1ZV',
                'dl_no' => '20/21-3341',
                'today_sales' => 4500.00,
                'month_sales' => 95000.00,
                'stock_value' => 280000.00,
                'low_stock' => 2,
                'pending_orders' => 0,
                'status' => 'ACTIVE',
                'type' => 'Retail Outlet',
            ],
        ];

        // 4. WAREHOUSE CONTROL WIDGET
        $warehouseStats = [
            'stock_value' => $totalStockVal,
            'available_skus' => Product::where('status', 'active')->count(),
            'low_stock' => $lowStockCount,
            'near_expiry' => $nearExpiryCount,
            'expired' => $expiredCount,
            'pending_receipts' => Purchase::where('status', 'DRAFT')->count(),
            'pending_dispatches' => StockTransfer::where('status', 'DISPATCHED')->count(),
        ];

        // 5. PURCHASE ORDERS WIDGET & BANNER ALERT
        $poCounts = [
            'new' => PurchaseOrder::where('status', 'SENT')->count(),
            'pending' => PurchaseOrder::where('status', 'SENT')->count(),
            'approved' => PurchaseOrder::where('status', 'APPROVED')->count(),
            'dispatched' => PurchaseOrder::where('status', 'DISPATCHED')->count(),
            'completed' => PurchaseOrder::where('status', 'COMPLETED')->count(),
        ];

        $latestPendingPo = PurchaseOrder::where('status', 'SENT')->latest()->first();

        // 6. SUPPLIER PURCHASES & TOP SUPPLIERS
        $todayPurchase = (float) Purchase::whereDate('invoice_date', $today)->where('status', 'POSTED')->sum('net_amount');
        $monthPurchase = (float) Purchase::whereMonth('invoice_date', $now->month)->whereYear('invoice_date', $now->year)->where('status', 'POSTED')->sum('net_amount');
        $outstandingSupplierPayable = (float) Purchase::where('payment_status', 'Unpaid')->sum('net_amount');

        $topSuppliers = Supplier::withCount('purchases')->take(5)->get();

        // 7. GST LIABILITY OVERVIEW
        $outputGst = (float) Bill::whereMonth('bill_date', $now->month)->whereYear('bill_date', $now->year)->where('status', 'Completed')->sum('gst_amount');
        $inputGst = (float) Purchase::whereMonth('invoice_date', $now->month)->whereYear('invoice_date', $now->year)->where('status', 'POSTED')->sum('gst_amount');
        $netGstLiability = max(0, $outputGst - $inputGst);

        // 8. EXPIRY BREAKDOWN
        $expiryBreakdown = [
            'expired' => $expiredCount,
            'days_30' => Batch::whereDate('expiry_date', '>=', $now)->whereDate('expiry_date', '<=', $now->copy()->addDays(30))->where('stock_qty', '>', 0)->count(),
            'days_60' => Batch::whereDate('expiry_date', '>=', $now)->whereDate('expiry_date', '<=', $now->copy()->addDays(60))->where('stock_qty', '>', 0)->count(),
            'days_90' => Batch::whereDate('expiry_date', '>=', $now)->whereDate('expiry_date', '<=', $now->copy()->addDays(90))->where('stock_qty', '>', 0)->count(),
            'days_180' => Batch::whereDate('expiry_date', '>=', $now)->whereDate('expiry_date', '<=', $now->copy()->addDays(180))->where('stock_qty', '>', 0)->count(),
        ];

        // 9. RECENT AUDIT TRAIL
        $recentAudit = DB::table('activity_logs')->latest()->take(6)->get();
        if ($recentAudit->isEmpty()) {
            $recentAudit = collect([
                (object)['module' => 'PurchaseOrder', 'action' => 'Sent Purchase Order', 'description' => 'Pharmacist sent Purchase Order PO-2026-00001 for DAVAHOME Udaipur', 'created_at' => $now->subMinutes(5)],
                (object)['module' => 'Purchase', 'action' => 'Posted Supplier Invoice', 'description' => 'Admin posted Supplier Invoice PUR-SUP-001 (Rs. 1,795.50)', 'created_at' => $now->subMinutes(15)],
                (object)['module' => 'Billing', 'action' => 'Completed POS Bill', 'description' => 'Walk-in customer sale completed (Rs. 735.65)', 'created_at' => $now->subMinutes(45)],
            ]);
        }

        // 10. STAFF OVERVIEW
        $staffStats = [
            'total' => User::count(),
            'admins' => User::where('role', 'admin')->count(),
            'pharmacists' => User::where('role', 'pharmacist')->count(),
            'warehouse' => User::where('role', 'warehouse')->count(),
        ];

        return view('modules.dashboard.admin_dashboard', compact(
            'user', 'scope', 'timeFilter',
            'pendingPoCount', 'lowStockCount', 'nearExpiryCount', 'expiredCount', 'pendingTransferCount',
            'totalSalesVal', 'totalPurchaseVal', 'netSalesVal', 'totalStockVal',
            'outlets', 'warehouseStats', 'poCounts', 'latestPendingPo',
            'todayPurchase', 'monthPurchase', 'outstandingSupplierPayable', 'topSuppliers',
            'outputGst', 'inputGst', 'netGstLiability',
            'expiryBreakdown', 'recentAudit', 'staffStats'
        ));
    }

    /**
     * Render Unchanged Pharmacist POS Dashboard.
     */
    protected function pharmacistPosDashboard($user)
    {
        $today = Carbon::today('Asia/Kolkata');
        $now = Carbon::now('Asia/Kolkata');

        $stats = [
            'today_sales' => (float) Bill::whereDate('bill_date', $today)->where('status', 'Completed')->sum('net_amount'),
            'today_return' => (float) (DB::table('bill_returns')->whereDate('return_date', $today)->sum('refund_amount') ?? 0),
            'monthly_sales' => (float) Bill::whereMonth('bill_date', $now->month)->whereYear('bill_date', $now->year)->where('status', 'Completed')->sum('net_amount'),
            'monthly_return' => (float) (DB::table('bill_returns')->whereMonth('return_date', $now->month)->whereYear('return_date', $now->year)->sum('refund_amount') ?? 0),
            'low_stock_count' => Batch::where('is_active', true)->where('stock_qty', '>', 0)->whereHas('product', function ($q) {
                $q->whereColumn('batches.stock_qty', '<=', 'products.min_stock_level');
            })->count(),
            'near_expiry_count' => Batch::whereDate('expiry_date', '>=', $now)->whereDate('expiry_date', '<=', $now->copy()->addMonths(6))->where('stock_qty', '>', 0)->count(),
            'expired_count' => Batch::whereDate('expiry_date', '<', $now)->where('stock_qty', '>', 0)->count(),
            'pending_credit' => (float) (Customer::sum('outstanding_balance') ?? 0),
            'bills_today_count' => Bill::whereDate('bill_date', $today)->whereIn('status', ['Completed', 'Returned'])->count(),
            'total_bills_count' => Bill::whereIn('status', ['Completed', 'Returned'])->count(),
            'customers_today_count' => Bill::whereDate('bill_date', $today)->where('status', 'Completed')->whereNotNull('customer_phone')->distinct('customer_phone')->count('customer_phone'),
            'stock_value' => (float) (Batch::selectRaw('SUM(stock_qty * purchase_rate) as total_val')->value('total_val') ?? 0),
            'gross_margin' => 0,
            'total_customers' => Bill::where('status', 'Completed')->whereNotNull('customer_phone')->distinct('customer_phone')->count('customer_phone'),
            'shortbook_count' => \App\Models\ShortbookHistory::whereNull('fulfilled_at')->count(),
        ];

        return view('dashboard', compact('user', 'stats'));
    }
}
