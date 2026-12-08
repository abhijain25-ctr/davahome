<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\OutletCashTransaction;
use App\Models\OutletDailyClosing;
use App\Services\OutletCashService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminCashController extends Controller
{
    public function __construct()
    {
        $this->authorizeAdmin();
    }

    protected function authorizeAdmin()
    {
        $user = Auth::user();
        if (!$user || (method_exists($user, 'isAdmin') && !$user->isAdmin())) {
            abort(403, 'Unauthorized access: Admin authorization required.');
        }
    }

    /**
     * Admin Cash Approval Center (/admin/cash-approvals).
     */
    public function approvals(Request $request)
    {
        $this->authorizeAdmin();

        $statusFilter = $request->input('status', 'PENDING');
        $outletFilter = $request->input('outlet_id', 'All');

        $query = OutletCashTransaction::with(['outlet', 'submitter', 'approver', 'rejecter'])
            ->latest('submitted_at');

        if ($statusFilter !== 'All') {
            $query->where('status', $statusFilter);
        }

        if ($outletFilter !== 'All') {
            $query->where('outlet_id', $outletFilter);
        }

        // Separate Deposits and Expenses
        $depositsQuery = (clone $query)->where('transaction_type', 'CASH_DEPOSIT');
        $expensesQuery = (clone $query)->where('transaction_type', 'CASH_EXPENSE');

        $deposits = $depositsQuery->get();
        $expenses = $expensesQuery->get();

        $outlets = Outlet::all();

        // Badge Count
        $pendingCount = OutletCashTransaction::where('status', 'PENDING')
            ->whereIn('transaction_type', ['CASH_DEPOSIT', 'CASH_EXPENSE'])
            ->count();

        return view('admin.cash.approvals', compact(
            'deposits', 'expenses', 'outlets', 'statusFilter', 'outletFilter', 'pendingCount'
        ));
    }

    /**
     * Approve Cash Deposit or Expense.
     * Available Cash at Outlet decreases ONLY upon approval!
     */
    public function approve(Request $request, $id)
    {
        $this->authorizeAdmin();

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $transaction = OutletCashTransaction::where('id', $id)->lockForUpdate()->first();

            if (!$transaction) {
                return back()->with('error', "Transaction not found.");
            }

            if ($transaction->status !== 'PENDING') {
                return back()->with('error', "Transaction {$transaction->reference_no} is already {$transaction->status}.");
            }

            // Apply cash outflow reduction
            $transaction->status = 'APPROVED';
            $transaction->cash_out = $transaction->amount;
            $transaction->approved_by = Auth::id();
            $transaction->approved_at = now();
            $transaction->save();

            $outletName = $transaction->outlet ? $transaction->outlet->store_name : 'Outlet';
            $outletCode = $transaction->outlet ? $transaction->outlet->store_code : '';

            // Create Outlet-Specific Approval Notification idempotently
            $type = $transaction->transaction_type === 'CASH_DEPOSIT' ? 'cash_deposit_approved' : 'expense_approved';
            $title = $transaction->transaction_type === 'CASH_DEPOSIT' ? '✅ Cash Deposit Approved' : '✅ Expense Approved';
            $typeNameStr = $transaction->transaction_type === 'CASH_DEPOSIT' ? 'cash deposit' : 'expense';
            $msg = "Your {$typeNameStr} of ₹" . number_format($transaction->amount, 2) . " ({$transaction->reference_no}) has been approved by Admin.\nOutlet: {$outletName}" . ($outletCode ? " ({$outletCode})" : "");

            \App\Models\Notification::firstOrCreate([
                'transaction_id' => $transaction->id,
                'type' => $type,
            ], [
                'outlet_id' => $transaction->outlet_id,
                'user_id' => $transaction->submitted_by,
                'title' => $title,
                'message' => $msg,
                'reference_no' => $transaction->reference_no,
                'amount' => $transaction->amount,
                'is_read' => false,
            ]);

            return back()->with('success', "✅ Approved {$transaction->transaction_type} {$transaction->reference_no} of ₹" . number_format($transaction->amount, 2) . " for {$outletName}! Physical Available Cash updated.");
        });
    }

    /**
     * Reject Cash Deposit or Expense.
     * Available Cash remains UNCHANGED. Rejection reason required.
     */
    public function reject(Request $request, $id)
    {
        $this->authorizeAdmin();

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ], [
            'rejection_reason.required' => 'Please provide a clear rejection reason for the record.',
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id) {
            $transaction = OutletCashTransaction::where('id', $id)->lockForUpdate()->first();

            if (!$transaction) {
                return back()->with('error', "Transaction not found.");
            }

            if ($transaction->status !== 'PENDING') {
                return back()->with('error', "Transaction {$transaction->reference_no} is already {$transaction->status}.");
            }

            $transaction->status = 'REJECTED';
            $transaction->cash_out = 0; // Unchanged cash
            $transaction->rejected_by = Auth::id();
            $transaction->rejected_at = now();
            $transaction->rejection_reason = trim($request->rejection_reason);
            $transaction->save();

            $outletName = $transaction->outlet ? $transaction->outlet->store_name : 'Outlet';
            $outletCode = $transaction->outlet ? $transaction->outlet->store_code : '';

            // Create Outlet-Specific Rejection Notification idempotently
            $type = $transaction->transaction_type === 'CASH_DEPOSIT' ? 'cash_deposit_rejected' : 'expense_rejected';
            $title = $transaction->transaction_type === 'CASH_DEPOSIT' ? '❌ Cash Deposit Rejected' : '❌ Expense Rejected';
            $typeNameStr = $transaction->transaction_type === 'CASH_DEPOSIT' ? 'cash deposit' : 'expense';
            $msg = "Your {$typeNameStr} of ₹" . number_format($transaction->amount, 2) . " ({$transaction->reference_no}) was rejected by Admin.\nOutlet: {$outletName}" . ($outletCode ? " ({$outletCode})" : "") . ($transaction->rejection_reason ? "\nReason: {$transaction->rejection_reason}" : "");

            \App\Models\Notification::firstOrCreate([
                'transaction_id' => $transaction->id,
                'type' => $type,
            ], [
                'outlet_id' => $transaction->outlet_id,
                'user_id' => $transaction->submitted_by,
                'title' => $title,
                'message' => $msg,
                'reference_no' => $transaction->reference_no,
                'amount' => $transaction->amount,
                'rejection_reason' => $transaction->rejection_reason,
                'is_read' => false,
            ]);

            return back()->with('info', "❌ Rejected {$transaction->transaction_type} {$transaction->reference_no}. Available Cash remains unchanged. Reason: {$transaction->rejection_reason}");
        });
    }

    /**
     * Stream uploaded receipt document for verification.
     */
    public function viewReceipt($id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $transaction = OutletCashTransaction::findOrFail($id);

        if ($user->role !== 'admin') {
            $userOutletId = $user->outlet_id ?: 1;
            if ((int)$transaction->outlet_id !== (int)$userOutletId) {
                abort(403, 'Unauthorized access: You do not have permission to view cash receipts from another outlet.');
            }
        }

        if (!$transaction->receipt_path) {
            abort(404, "No receipt attachment associated with transaction {$transaction->reference_no}.");
        }

        $fullPath = storage_path('app/public/' . $transaction->receipt_path);

        if (!file_exists($fullPath)) {
            // Check direct app storage
            $altPath = storage_path('app/' . $transaction->receipt_path);
            if (file_exists($altPath)) {
                $fullPath = $altPath;
            } else {
                abort(404, "Receipt file for transaction {$transaction->reference_no} was not found on storage disk.");
            }
        }

        $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';
        $filename = $transaction->receipt_original_name ?: basename($fullPath);

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * Admin Outlet Specific Cash Dashboard (/admin/outlets/{outletId}/cash).
     */
    public function outletCash(Request $request, $outletId)
    {
        $outlet = Outlet::findOrFail($outletId);
        $month = $request->input('month', date('m'));
        $year = $request->input('year', date('Y'));

        $availableCash = OutletCashService::getAvailableCash($outletId);
        $collection = OutletCashService::getTodayCollection($outletId);
        $pending = OutletCashService::getPendingTotals($outletId);

        $query = OutletCashTransaction::where('outlet_id', $outletId)
            ->with(['submitter', 'approver', 'rejecter'])
            ->orderBy('id', 'asc');

        if ($request->filled('month')) {
            $query->whereMonth('transaction_date', $month);
        }
        if ($request->filled('year')) {
            $query->whereYear('transaction_date', $year);
        }

        $ledger = $query->get();

        // Calculate running balances for ledger
        $runningBalance = 0;
        foreach ($ledger as $tx) {
            if ($tx->status === 'APPROVED') {
                $runningBalance += ($tx->cash_in - $tx->cash_out);
            }
            $tx->running_balance = $runningBalance;
        }

        // Reverse for display so latest is at top
        $ledgerDisplay = $ledger->reverse();

        $dailyClosings = OutletDailyClosing::where('outlet_id', $outletId)
            ->latest('closing_date')
            ->get();

        return view('admin.cash.outlet_cash', compact(
            'outlet', 'availableCash', 'collection', 'pending',
            'ledgerDisplay', 'dailyClosings', 'month', 'year'
        ));
    }

    /**
     * Admin All-Outlets Cash Overview (/admin/cash-overview).
     */
    public function overview(Request $request)
    {
        $outlets = Outlet::orderBy('store_code')->get();
        $totalOutletsCount = $outlets->count();
        $activeOutletsCount = $outlets->where('status', 'active')->count();

        $selectedOutletId = $request->input('outlet_id', 'all');
        $fromDate = $request->input('from_date', date('Y-m-d'));
        $toDate = $request->input('to_date', date('Y-m-d'));

        // Handle date range boundaries
        if ($fromDate > $toDate) {
            $tmp = $fromDate;
            $fromDate = $toDate;
            $toDate = $tmp;
        }

        $targetOutletIds = [];
        if ($selectedOutletId !== 'all' && is_numeric($selectedOutletId)) {
            $targetOutlet = Outlet::find($selectedOutletId);
            if ($targetOutlet) {
                $targetOutletIds = [$targetOutlet->id];
            } else {
                $selectedOutletId = 'all';
                $targetOutletIds = $outlets->pluck('id')->toArray();
            }
        } else {
            $selectedOutletId = 'all';
            $targetOutletIds = $outlets->pluck('id')->toArray();
        }

        // 1. TOP KPI CARDS
        $totalAvailableCash = 0;
        foreach ($targetOutletIds as $oid) {
            $totalAvailableCash += OutletCashService::getAvailableCash($oid);
        }

        // Cash Sales within date range
        $cashSalesQuery = OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
            ->where('transaction_type', 'CASH_SALE')
            ->where('status', 'APPROVED')
            ->whereBetween('transaction_date', [$fromDate, $toDate]);
        $totalCashSales = (float) $cashSalesQuery->sum('cash_in');

        // Approved Deposits within date range
        $approvedDepositsQuery = OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
            ->where('transaction_type', 'CASH_DEPOSIT')
            ->where('status', 'APPROVED')
            ->whereBetween('transaction_date', [$fromDate, $toDate]);
        $totalApprovedDeposits = (float) $approvedDepositsQuery->sum('amount');

        // Approved Expenses within date range
        $approvedExpensesQuery = OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
            ->where('transaction_type', 'CASH_EXPENSE')
            ->where('status', 'APPROVED')
            ->whereBetween('transaction_date', [$fromDate, $toDate]);
        $totalApprovedExpenses = (float) $approvedExpensesQuery->sum('amount');

        // Pending Totals
        $pendingDeposits = (float) OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
            ->where('transaction_type', 'CASH_DEPOSIT')
            ->where('status', 'PENDING')
            ->sum('amount');

        $pendingExpenses = (float) OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
            ->where('transaction_type', 'CASH_EXPENSE')
            ->where('status', 'PENDING')
            ->sum('amount');

        // 2. COLLECTION BREAKDOWN (Cash, UPI, Card) within date range
        $collectionsQuery = OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
            ->where('transaction_type', 'CASH_SALE')
            ->where('status', 'APPROVED')
            ->whereBetween('transaction_date', [$fromDate, $toDate]);
        
        $cashCollection = (float) (clone $collectionsQuery)->sum('cash_in');
        $upiCollection = (float) (clone $collectionsQuery)->sum('upi_amount');
        $cardCollection = (float) (clone $collectionsQuery)->sum('card_amount');
        $totalCollection = $cashCollection + $upiCollection + $cardCollection;

        // 3. CASH FLOW BREAKDOWN
        $cashInflow = $totalCashSales + $totalApprovedDeposits;
        $cashOutflow = $totalApprovedExpenses;
        $netCashMovement = $cashInflow - $cashOutflow;

        // 4. CASH RECONCILIATION
        $openingBalance = (float) OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
            ->where('transaction_type', 'OPENING_BALANCE')
            ->sum('amount');

        $expectedClosing = $openingBalance + $totalCashSales + $totalApprovedDeposits - $totalApprovedExpenses;

        $latestClosingRecord = OutletDailyClosing::whereIn('outlet_id', $targetOutletIds)
            ->whereBetween('closing_date', [$fromDate, $toDate])
            ->latest('closing_date')
            ->latest('id')
            ->first();

        $actualClosing = $latestClosingRecord ? (float) $latestClosingRecord->physical_cash : null;
        $variance = $actualClosing !== null ? ($actualClosing - $expectedClosing) : null;
        
        $reconciliationStatus = 'CLOSING_NOT_RECORDED';
        if ($actualClosing !== null) {
            $reconciliationStatus = (abs($variance) < 0.01) ? 'RECONCILED' : 'VARIANCE';
        }

        // 5. OUTLET-WISE SUMMARY TABLE
        $outletSummaries = [];
        foreach ($outlets as $o) {
            if ($selectedOutletId !== 'all' && $o->id != $selectedOutletId) {
                continue;
            }

            $avail = OutletCashService::getAvailableCash($o->id);

            $oCashSales = (float) OutletCashTransaction::where('outlet_id', $o->id)
                ->where('transaction_type', 'CASH_SALE')
                ->where('status', 'APPROVED')
                ->whereBetween('transaction_date', [$fromDate, $toDate])
                ->sum('cash_in');

            $oApprDep = (float) OutletCashTransaction::where('outlet_id', $o->id)
                ->where('transaction_type', 'CASH_DEPOSIT')
                ->where('status', 'APPROVED')
                ->whereBetween('transaction_date', [$fromDate, $toDate])
                ->sum('amount');

            $oApprExp = (float) OutletCashTransaction::where('outlet_id', $o->id)
                ->where('transaction_type', 'CASH_EXPENSE')
                ->where('status', 'APPROVED')
                ->whereBetween('transaction_date', [$fromDate, $toDate])
                ->sum('amount');

            $oPendDep = (float) OutletCashTransaction::where('outlet_id', $o->id)
                ->where('transaction_type', 'CASH_DEPOSIT')
                ->where('status', 'PENDING')
                ->sum('amount');

            $oOpening = (float) OutletCashTransaction::where('outlet_id', $o->id)
                ->where('transaction_type', 'OPENING_BALANCE')
                ->sum('amount');

            $oExpected = $oOpening + $oCashSales + $oApprDep - $oApprExp;

            $oClosingRecord = OutletDailyClosing::where('outlet_id', $o->id)
                ->whereBetween('closing_date', [$fromDate, $toDate])
                ->latest('closing_date')
                ->latest('id')
                ->first();

            $oActual = $oClosingRecord ? (float) $oClosingRecord->physical_cash : null;
            $oVar = $oActual !== null ? ($oActual - $oExpected) : null;
            
            $oStatus = 'CLOSING_NOT_RECORDED';
            if ($oActual !== null) {
                $oStatus = (abs($oVar) < 0.01) ? 'RECONCILED' : 'VARIANCE';
            }

            $outletSummaries[] = [
                'outlet' => $o,
                'available_cash' => $avail,
                'cash_sales' => $oCashSales,
                'pending_deposits' => $oPendDep,
                'approved_deposits' => $oApprDep,
                'approved_expenses' => $oApprExp,
                'expected_closing' => $oExpected,
                'actual_closing' => $oActual,
                'variance' => $oVar,
                'status' => $oStatus,
            ];
        }

        // 6. DAILY CASH TREND CHART DATASET
        $trendDates = [];
        $trendSales = [];
        $trendDeposits = [];
        $trendExpenses = [];
        $trendNet = [];

        // Build array of dates from fromDate to toDate (max 30 days)
        $start = Carbon::parse($fromDate);
        $end = Carbon::parse($toDate);
        if ($start->diffInDays($end) > 30) {
            $start = (clone $end)->subDays(30);
        }

        $curr = clone $start;
        while ($curr->lte($end)) {
            $dStr = $curr->format('Y-m-d');
            $trendDates[] = $curr->format('d M');

            $dSales = (float) OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
                ->where('transaction_type', 'CASH_SALE')
                ->where('status', 'APPROVED')
                ->where('transaction_date', $dStr)
                ->sum('cash_in');

            $dDep = (float) OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
                ->where('transaction_type', 'CASH_DEPOSIT')
                ->where('status', 'APPROVED')
                ->where('transaction_date', $dStr)
                ->sum('amount');

            $dExp = (float) OutletCashTransaction::whereIn('outlet_id', $targetOutletIds)
                ->where('transaction_type', 'CASH_EXPENSE')
                ->where('status', 'APPROVED')
                ->where('transaction_date', $dStr)
                ->sum('amount');

            $trendSales[] = $dSales;
            $trendDeposits[] = $dDep;
            $trendExpenses[] = $dExp;
            $trendNet[] = ($dSales + $dDep) - $dExp;

            $curr->addDay();
        }

        $hasTrendData = (array_sum($trendSales) + array_sum($trendDeposits) + array_sum($trendExpenses)) > 0;

        // 7. RECENT CASH ACTIVITY TABLE
        $activities = OutletCashTransaction::with(['outlet', 'submitter'])
            ->whereIn('outlet_id', $targetOutletIds)
            ->whereBetween('transaction_date', [$fromDate, $toDate])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $lastRefreshedAt = Carbon::now('Asia/Kolkata')->format('d-m-Y H:i:s');

        return view('admin.cash.overview', compact(
            'outlets',
            'totalOutletsCount',
            'activeOutletsCount',
            'selectedOutletId',
            'fromDate',
            'toDate',
            'totalAvailableCash',
            'totalCashSales',
            'totalApprovedDeposits',
            'totalApprovedExpenses',
            'pendingDeposits',
            'pendingExpenses',
            'cashCollection',
            'upiCollection',
            'cardCollection',
            'totalCollection',
            'cashInflow',
            'cashOutflow',
            'netCashMovement',
            'openingBalance',
            'expectedClosing',
            'actualClosing',
            'variance',
            'reconciliationStatus',
            'outletSummaries',
            'trendDates',
            'trendSales',
            'trendDeposits',
            'trendExpenses',
            'trendNet',
            'hasTrendData',
            'activities',
            'lastRefreshedAt'
        ));
    }

    /**
     * Export Admin Cash Overview Summary & Transactions to CSV.
     */
    public function exportOverviewCsv(Request $request)
    {
        $outlets = Outlet::orderBy('store_code')->get();
        $selectedOutletId = $request->input('outlet_id', 'all');
        $fromDate = $request->input('from_date', date('Y-m-d'));
        $toDate = $request->input('to_date', date('Y-m-d'));

        if ($fromDate > $toDate) {
            $tmp = $fromDate;
            $fromDate = $toDate;
            $toDate = $tmp;
        }

        $targetOutletIds = [];
        if ($selectedOutletId !== 'all' && is_numeric($selectedOutletId)) {
            $targetOutlet = Outlet::find($selectedOutletId);
            if ($targetOutlet) {
                $targetOutletIds = [$targetOutlet->id];
            } else {
                $selectedOutletId = 'all';
                $targetOutletIds = $outlets->pluck('id')->toArray();
            }
        } else {
            $selectedOutletId = 'all';
            $targetOutletIds = $outlets->pluck('id')->toArray();
        }

        $outletNameTag = ($selectedOutletId !== 'all' && isset($targetOutlet)) ? $targetOutlet->store_code : 'ALL_OUTLETS';
        $fileName = "DAVAHOME_Cash_Overview_{$outletNameTag}_{$fromDate}_to_{$toDate}.csv";

        $transactions = OutletCashTransaction::with(['outlet', 'submitter'])
            ->whereIn('outlet_id', $targetOutletIds)
            ->whereBetween('transaction_date', [$fromDate, $toDate])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=\"{$fileName}\"",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($transactions, $fromDate, $toDate, $outletNameTag) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // UTF-8 BOM

            // CSV Header Title
            fputcsv($file, ["DAVAHOME RX POS - ADMIN CASH OVERVIEW REPORT"]);
            fputcsv($file, ["Scope:", $outletNameTag]);
            fputcsv($file, ["Date Range:", "{$fromDate} to {$toDate}"]);
            fputcsv($file, ["Exported At:", date('d-m-Y H:i:s')]);
            fputcsv($file, []);

            // Data Table Headers
            fputcsv($file, [
                'ID',
                'Date',
                'Outlet Code',
                'Outlet Name',
                'Transaction Type',
                'Reference No',
                'Amount (Rs.)',
                'Cash In (Rs.)',
                'Cash Out (Rs.)',
                'Status',
                'Submitted By',
                'Employee Code',
                'Description'
            ]);

            foreach ($transactions as $t) {
                fputcsv($file, [
                    $t->id,
                    $t->transaction_date,
                    $t->outlet->store_code ?? 'N/A',
                    $t->outlet->store_name ?? 'N/A',
                    $t->transaction_type,
                    $t->reference_no ?: '-',
                    number_format((float)$t->amount, 2, '.', ''),
                    number_format((float)$t->cash_in, 2, '.', ''),
                    number_format((float)$t->cash_out, 2, '.', ''),
                    $t->status,
                    $t->submitter_name,
                    $t->submitter_code,
                    $t->description
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export Outlet Cash Ledger to Excel / CSV.
     */
    public function exportExcel(Request $request, $outletId)
    {
        $outlet = Outlet::findOrFail($outletId);
        $month = $request->input('month', date('m'));
        $year = $request->input('year', date('Y'));

        $fileName = "DAVAHOME_{$outlet->store_code}_Cash_Ledger_{$year}_{$month}.csv";

        $transactions = OutletCashTransaction::where('outlet_id', $outletId)
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->with(['submitter', 'approver'])
            ->orderBy('id', 'asc')
            ->get();

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$fileName}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($transactions, $outlet) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ["DAVAHOME PHARMACY SYSTEM - CASH LEDGER REPORT"]);
            fputcsv($file, ["Outlet:", $outlet->store_name, "Store Code:", $outlet->store_code]);
            fputcsv($file, ["Generated At:", date('d/m/Y H:i:s')]);
            fputcsv($file, []);
            fputcsv($file, ["DATE", "TYPE", "REFERENCE", "DESCRIPTION", "EXPENSE TYPE", "CASH IN (₹)", "CASH OUT (₹)", "STATUS", "SUBMITTED BY", "APPROVED BY"]);

            $balance = 0;
            foreach ($transactions as $tx) {
                if ($tx->status === 'APPROVED') {
                    $balance += ($tx->cash_in - $tx->cash_out);
                }

                fputcsv($file, [
                    $tx->transaction_date,
                    $tx->transaction_type,
                    $tx->reference_no,
                    $tx->description,
                    $tx->expense_type ?: 'N/A',
                    number_format($tx->cash_in, 2, '.', ''),
                    number_format($tx->cash_out, 2, '.', ''),
                    $tx->status,
                    $tx->submitter_name . ' (' . $tx->submitter_code . ')',
                    $tx->approver ? $tx->approver->name : 'N/A',
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ["FINAL PHYSICAL AVAILABLE CASH", "", "", "", "", "", number_format($balance, 2, '.', '')]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Dedicated Approval Audit Log Page (/admin/reports/approval-audit).
     * Complete historical audit trail with filters, search, and CSV export.
     */
    public function approvalAudit(Request $request)
    {
        $outletFilter = $request->input('outlet_id', 'All');
        $statusFilter = $request->input('status', 'All');
        $typeFilter = $request->input('type', 'All');
        $search = trim($request->input('search', ''));
        $fromDate = $request->input('from_date', '');
        $toDate = $request->input('to_date', '');

        $query = OutletCashTransaction::with(['outlet', 'submitter', 'approver', 'rejecter'])
            ->latest('updated_at');

        if ($outletFilter !== 'All') {
            $query->where('outlet_id', $outletFilter);
        }

        if ($statusFilter !== 'All') {
            $query->where('status', $statusFilter);
        }

        if ($typeFilter !== 'All') {
            $query->where('transaction_type', $typeFilter);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($fromDate)) {
            $query->whereDate('transaction_date', '>=', $fromDate);
        }

        if (!empty($toDate)) {
            $query->whereDate('transaction_date', '<=', $toDate);
        }

        $auditLogs = $query->paginate(20)->withQueryString();
        $outlets = Outlet::all();

        return view('admin.reports.approval_audit', compact(
            'auditLogs', 'outlets', 'outletFilter', 'statusFilter', 'typeFilter',
            'search', 'fromDate', 'toDate'
        ));
    }

    /**
     * Export Complete Approval Audit Log to CSV/Excel.
     */
    public function exportApprovalAuditCsv(Request $request)
    {
        $outletFilter = $request->input('outlet_id', 'All');
        $statusFilter = $request->input('status', 'All');
        $typeFilter = $request->input('type', 'All');
        $search = trim($request->input('search', ''));
        $fromDate = $request->input('from_date', '');
        $toDate = $request->input('to_date', '');

        $query = OutletCashTransaction::with(['outlet', 'submitter', 'approver', 'rejecter'])
            ->latest('updated_at');

        if ($outletFilter !== 'All') {
            $query->where('outlet_id', $outletFilter);
        }
        if ($statusFilter !== 'All') {
            $query->where('status', $statusFilter);
        }
        if ($typeFilter !== 'All') {
            $query->where('transaction_type', $typeFilter);
        }
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if (!empty($fromDate)) {
            $query->whereDate('transaction_date', '>=', $fromDate);
        }
        if (!empty($toDate)) {
            $query->whereDate('transaction_date', '<=', $toDate);
        }

        $logs = $query->get();
        $fileName = "DAVAHOME_Approval_Audit_Log_" . date('Ymd_His') . ".csv";

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$fileName}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ["DAVAHOME PHARMACY SYSTEM - COMPLETE APPROVAL AUDIT LOG"]);
            fputcsv($file, ["Generated At:", date('d/m/Y H:i:s')]);
            fputcsv($file, []);
            fputcsv($file, ["STATUS", "OUTLET", "STORE CODE", "REFERENCE NO", "TYPE", "AMOUNT (₹)", "SUBMITTED BY", "SUBMITTED AT", "ACTION BY", "ACTION AT", "REJECTION REASON"]);

            foreach ($logs as $l) {
                $actionBy = $l->approver ? $l->approver->name : ($l->rejecter ? $l->rejecter->name : 'N/A');
                fputcsv($file, [
                    $l->status,
                    $l->outlet ? $l->outlet->store_name : 'N/A',
                    $l->outlet ? $l->outlet->store_code : 'N/A',
                    $l->reference_no,
                    $l->transaction_type,
                    number_format($l->amount, 2, '.', ''),
                    $l->submitter_name . ' (' . $l->submitter_code . ')',
                    $l->submitted_at ? \Carbon\Carbon::parse($l->submitted_at)->format('d/m/Y H:i') : '',
                    $actionBy,
                    $l->updated_at ? \Carbon\Carbon::parse($l->updated_at)->format('d/m/Y H:i') : '',
                    $l->rejection_reason ?: ''
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
