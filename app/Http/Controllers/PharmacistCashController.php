<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\OutletCashTransaction;
use App\Models\OutletDailyClosing;
use App\Services\OutletCashService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PharmacistCashController extends Controller
{
    /**
     * Pharmacist Cash Management Dashboard & Reporting Page.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Enforce Outlet Isolation: Pharmacist accesses ONLY their assigned outlet
        $outletId = $user->outlet_id ?: 1;
        $outlet = Outlet::findOrFail($outletId);

        $today = Carbon::today('Asia/Kolkata')->format('Y-m-d');

        // Financial Metrics
        $availableCash = OutletCashService::getAvailableCash($outletId);
        $collection = OutletCashService::getTodayCollection($outletId, $today);
        $pending = OutletCashService::getPendingTotals($outletId);

        // Recent Outlet Cash Ledger
        $transactions = OutletCashTransaction::where('outlet_id', $outletId)
            ->with(['submitter', 'approver', 'rejecter'])
            ->orderBy('id', 'desc')
            ->paginate(15);

        // Outlet Isolated Notifications
        $notifications = \App\Models\Notification::where(function ($q) use ($user, $outletId) {
                $q->where('outlet_id', $outletId);
                if ($user && $user->id) {
                    $q->orWhere('user_id', $user->id);
                }
            })
            ->latest()
            ->limit(20)
            ->get();

        $unreadNotifications = $notifications->where('is_read', false);

        // Projected Cash calculation (for display reference only)
        $projectedCash = max(0, $availableCash - $pending['pending_deposits'] - $pending['pending_expenses']);

        return view('modules.pharmacist.cash_management', compact(
            'outlet', 'availableCash', 'collection', 'pending',
            'transactions', 'projectedCash', 'today', 'notifications', 'unreadNotifications'
        ));
    }

    /**
     * Stream uploaded receipt document with strict server-side outlet authorization.
     */
    public function viewReceipt($id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $transaction = OutletCashTransaction::findOrFail($id);

        // Server-side Outlet Isolation Check: Pharmacists can ONLY view receipts for their assigned outlet
        if ($user->role !== 'admin') {
            $userOutletId = $user->outlet_id ?: 1;
            if ((int)$transaction->outlet_id !== (int)$userOutletId) {
                \Illuminate\Support\Facades\Log::warning("Unauthorized receipt access attempt blocked", [
                    'user_id' => $user->id,
                    'user_outlet' => $userOutletId,
                    'transaction_id' => $transaction->id,
                    'transaction_outlet' => $transaction->outlet_id,
                ]);
                abort(403, 'Unauthorized access: You do not have permission to view cash receipts from another outlet.');
            }
        }

        if (!$transaction->receipt_path) {
            abort(404, "No receipt attachment associated with transaction {$transaction->reference_no}.");
        }

        $fullPath = storage_path('app/public/' . $transaction->receipt_path);

        if (!file_exists($fullPath)) {
            $altPath = storage_path('app/' . $transaction->receipt_path);
            if (file_exists($altPath)) {
                $fullPath = $altPath;
            } else {
                \Illuminate\Support\Facades\Log::error("Receipt file missing on storage disk", [
                    'transaction_id' => $transaction->id,
                    'receipt_path' => $transaction->receipt_path,
                ]);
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
     * Submit Cash Deposit Request (Status: PENDING APPROVAL).
     * Available Cash DOES NOT decrease yet.
     */
    public function storeDeposit(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $outletId = $user->outlet_id ?: 1;
        $outlet = Outlet::find($outletId);
        if (!$outlet) {
            return redirect()->back()->with('error', 'Assigned outlet record not found.');
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'amount' => 'required|numeric|min:1',
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf,webp|max:10240',
            'notes' => 'nullable|string|max:500',
        ], [
            'amount.required' => 'Deposit amount is required.',
            'amount.numeric' => 'Deposit amount must be a valid number.',
            'amount.min' => 'Deposit amount must be at least ₹1.00.',
            'receipt.required' => 'Deposit receipt attachment (ATM Slip / Bank Receipt) is mandatory.',
            'receipt.file' => 'Uploaded receipt must be a valid file.',
            'receipt.mimes' => 'Receipt file must be in JPG, PNG, WEBP, or PDF format.',
            'receipt.max' => 'Receipt file size must not exceed 10MB.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Cash Deposit submission failed due to validation errors. Please inspect the highlighted form requirements below.');
        }

        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $user, $outletId) {
                $receiptPath = null;
                $originalName = null;

                if ($request->hasFile('receipt')) {
                    $file = $request->file('receipt');
                    $originalName = $file->getClientOriginalName();
                    $receiptPath = $file->store('receipts/deposits', 'public');
                    if (!$receiptPath) {
                        throw new \Exception('Failed to persist uploaded receipt to storage disk.');
                    }
                }

                // Duplicate Submission Guard (10-second window)
                $recentDuplicate = OutletCashTransaction::where('outlet_id', $outletId)
                    ->where('transaction_type', 'CASH_DEPOSIT')
                    ->where('submitted_by', $user->id)
                    ->where('amount', $request->amount)
                    ->where('submitted_at', '>=', now()->subSeconds(10))
                    ->first();

                if ($recentDuplicate) {
                    return redirect()->route('pharmacist.cash.index')
                        ->with('info', "Deposit request {$recentDuplicate->reference_no} of ₹" . number_format($request->amount, 2) . " was already submitted and is pending Admin approval.");
                }

                $seq = OutletCashTransaction::where('transaction_type', 'CASH_DEPOSIT')->count() + 1;
                $refNo = 'DEP-' . date('Y') . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
                $todayDate = Carbon::today('Asia/Kolkata')->format('Y-m-d');

                $empName = $user->name;
                $empCode = !empty($user->employee_id) ? $user->employee_id : 'EMP-' . str_pad($user->id, 4, '0', STR_PAD_LEFT);

                OutletCashTransaction::create([
                    'outlet_id' => $outletId,
                    'transaction_type' => 'CASH_DEPOSIT',
                    'reference_no' => $refNo,
                    'amount' => $request->amount,
                    'cash_in' => 0,
                    'cash_out' => 0, // Unchanged until approved
                    'transaction_date' => $todayDate,
                    'status' => 'PENDING',
                    'description' => $request->notes ?: 'Cash Deposit Request to Bank',
                    'receipt_path' => $receiptPath,
                    'receipt_original_name' => $originalName,
                    'submitted_by' => $user->id,
                    'submitted_employee_name' => $empName,
                    'submitted_employee_code' => $empCode,
                    'submitted_at' => now(),
                ]);

                return redirect()->route('pharmacist.cash.index')
                    ->with('success', "Cash Deposit request {$refNo} of ₹" . number_format($request->amount, 2) . " submitted successfully! Status: PENDING ADMIN APPROVAL.");
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Cash Deposit Submission Error: " . $e->getMessage(), [
                'user_id' => $user->id,
                'outlet_id' => $outletId,
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Deposit submission failed due to a system error: ' . $e->getMessage());
        }
    }

    /**
     * Submit Daily Expense Request (Status: PENDING APPROVAL).
     * Available Cash DOES NOT decrease yet.
     */
    public function storeExpense(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $outletId = $user->outlet_id ?: 1;
        $outlet = Outlet::find($outletId);
        if (!$outlet) {
            return redirect()->back()->with('error', 'Assigned outlet record not found.');
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'expense_type' => 'required|string|max:100',
            'amount' => 'required|numeric|min:1',
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf,webp|max:10240',
            'description' => 'nullable|string|max:500',
        ], [
            'expense_type.required' => 'Expense category is required.',
            'amount.required' => 'Expense amount is required.',
            'amount.numeric' => 'Expense amount must be a valid number.',
            'amount.min' => 'Expense amount must be at least ₹1.00.',
            'receipt.required' => 'Bill or receipt file upload is mandatory.',
            'receipt.file' => 'Uploaded receipt must be a valid file.',
            'receipt.mimes' => 'Receipt file must be in JPG, PNG, WEBP, or PDF format.',
            'receipt.max' => 'Receipt file size must not exceed 10MB.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Expense submission failed due to validation errors. Please check the form and try again.');
        }

        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $user, $outletId) {
                $receiptPath = null;
                $originalName = null;

                if ($request->hasFile('receipt')) {
                    $file = $request->file('receipt');
                    $originalName = $file->getClientOriginalName();
                    $receiptPath = $file->store('receipts/expenses', 'public');
                    if (!$receiptPath) {
                        throw new \Exception('Failed to persist uploaded expense receipt to storage disk.');
                    }
                }

                // Duplicate Submission Guard (10-second window)
                $recentDuplicate = OutletCashTransaction::where('outlet_id', $outletId)
                    ->where('transaction_type', 'CASH_EXPENSE')
                    ->where('submitted_by', $user->id)
                    ->where('amount', $request->amount)
                    ->where('expense_type', $request->expense_type)
                    ->where('submitted_at', '>=', now()->subSeconds(10))
                    ->first();

                if ($recentDuplicate) {
                    return redirect()->route('pharmacist.cash.index')
                        ->with('info', "Expense request {$recentDuplicate->reference_no} of ₹" . number_format($request->amount, 2) . " was already submitted and is pending Admin approval.");
                }

                $seq = OutletCashTransaction::where('transaction_type', 'CASH_EXPENSE')->count() + 1;
                $refNo = 'EXP-' . date('Y') . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
                $todayDate = Carbon::today('Asia/Kolkata')->format('Y-m-d');

                $empName = $user->name;
                $empCode = !empty($user->employee_id) ? $user->employee_id : 'EMP-' . str_pad($user->id, 4, '0', STR_PAD_LEFT);

                OutletCashTransaction::create([
                    'outlet_id' => $outletId,
                    'transaction_type' => 'CASH_EXPENSE',
                    'reference_no' => $refNo,
                    'expense_type' => $request->expense_type,
                    'amount' => $request->amount,
                    'cash_in' => 0,
                    'cash_out' => 0, // Unchanged until approved
                    'transaction_date' => $todayDate,
                    'status' => 'PENDING',
                    'description' => $request->description ?: "Daily Expense ({$request->expense_type})",
                    'receipt_path' => $receiptPath,
                    'receipt_original_name' => $originalName,
                    'submitted_by' => $user->id,
                    'submitted_employee_name' => $empName,
                    'submitted_employee_code' => $empCode,
                    'submitted_at' => now(),
                ]);

                return redirect()->route('pharmacist.cash.index')
                    ->with('success', "Daily Expense request {$refNo} ({$request->expense_type}) of ₹" . number_format($request->amount, 2) . " submitted! Status: PENDING ADMIN APPROVAL.");
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Expense Submission Error: " . $e->getMessage(), [
                'user_id' => $user->id,
                'outlet_id' => $outletId,
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Expense submission failed due to a system error: ' . $e->getMessage());
        }
    }

    /**
     * Submit Daily Cash Closing Count.
     */
    public function storeDailyClosing(Request $request)
    {
        $user = Auth::user();
        $outletId = $user->outlet_id ?: 1;

        $request->validate([
            'physical_cash' => 'required|numeric|min:0',
            'reason' => 'nullable|string|max:500',
        ]);

        $todayDate = Carbon::today('Asia/Kolkata')->format('Y-m-d');
        $expectedCash = OutletCashService::getAvailableCash($outletId);
        $variance = $request->physical_cash - $expectedCash;

        OutletDailyClosing::updateOrCreate(
            ['outlet_id' => $outletId, 'closing_date' => $todayDate],
            [
                'expected_cash' => $expectedCash,
                'physical_cash' => $request->physical_cash,
                'variance_amount' => $variance,
                'reason' => $request->reason,
                'submitted_by' => $user->id,
                'status' => 'PENDING',
            ]
        );

        $varText = $variance == 0 ? "Perfect Match!" : ($variance > 0 ? "+₹" . number_format($variance, 2) . " Excess" : "-₹" . number_format(abs($variance), 2) . " Shortage");

        return redirect()->route('pharmacist.cash.index')
            ->with('success', "Daily Cash Closing recorded for {$todayDate}! Physical Count: ₹" . number_format($request->physical_cash, 2) . " ({$varText}). Submitted for Admin review.");
    }
}
