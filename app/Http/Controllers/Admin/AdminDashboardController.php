<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\User;
use App\Models\Staff;
use App\Models\Batch;
use App\Models\Offer;
use App\Models\OutletCashTransaction;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    /**
     * Dedicated Real Data-Driven Admin Dashboard with Approval Center.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user || (method_exists($user, 'isAdmin') && !$user->isAdmin())) {
            abort(403, 'Unauthorized access: Admin authorization required.');
        }

        // 1. Real KPI Summary Counts
        $totalOutlets = Outlet::count();
        $activeOutlets = Outlet::where('status', 'Active')->count();
        $inactiveOutlets = Outlet::where('status', 'Inactive')->count();
        $totalPharmacists = User::where('role', 'pharmacist')->count();

        // 2. Real Pending Approvals Data (Cash Deposits, Daily Expenses, Purchase Orders)
        $pendingDepositsCount = OutletCashTransaction::where('transaction_type', 'CASH_DEPOSIT')->where('status', 'PENDING')->count();
        $pendingDepositsAmount = OutletCashTransaction::where('transaction_type', 'CASH_DEPOSIT')->where('status', 'PENDING')->sum('amount');
        
        $pendingExpensesCount = OutletCashTransaction::where('transaction_type', 'CASH_EXPENSE')->where('status', 'PENDING')->count();
        $pendingExpensesAmount = OutletCashTransaction::where('transaction_type', 'CASH_EXPENSE')->where('status', 'PENDING')->sum('amount');
        
        $pendingPOsCount = class_exists(PurchaseOrder::class) ? PurchaseOrder::whereIn('status', ['SENT', 'PENDING'])->count() : 0;
        
        $totalPendingActions = $pendingDepositsCount + $pendingExpensesCount + $pendingPOsCount;

        // Latest 5 Pending Cash Transactions for Approval Center table
        $pendingTransactions = OutletCashTransaction::with(['outlet', 'submitter'])
            ->where('status', 'PENDING')
            ->latest('submitted_at')
            ->take(5)
            ->get();

        // Latest 5 Activity Logs (Approved, Rejected, or Created)
        $recentActivities = OutletCashTransaction::with(['outlet', 'submitter', 'approver', 'rejecter'])
            ->whereIn('status', ['APPROVED', 'REJECTED'])
            ->latest('updated_at')
            ->take(5)
            ->get();

        // 3. Real Stock / Expiry Summary (Indexed Database aggregate counts)
        $now = Carbon::now('Asia/Kolkata');
        $lowStockCount = Batch::where('is_active', true)->where('stock_qty', '>', 0)->where('stock_qty', '<=', 10)->count();
        $nearExpiryCount = Batch::where('is_active', true)->where('stock_qty', '>', 0)->whereDate('expiry_date', '>=', $now->startOfDay())->whereDate('expiry_date', '<=', $now->copy()->addDays(90))->count();
        $expiredCount = Batch::where('is_active', true)->whereDate('expiry_date', '<', $now->startOfDay())->count();

        // 4. Active Offers Count
        $activeOffersCount = Offer::where('status', 'ACTIVE')->count();

        return view('admin.dashboard', compact(
            'user',
            'totalOutlets',
            'activeOutlets',
            'inactiveOutlets',
            'totalPharmacists',
            'pendingDepositsCount',
            'pendingDepositsAmount',
            'pendingExpensesCount',
            'pendingExpensesAmount',
            'pendingPOsCount',
            'totalPendingActions',
            'pendingTransactions',
            'recentActivities',
            'lowStockCount',
            'nearExpiryCount',
            'expiredCount',
            'activeOffersCount'
        ));
    }
}
