<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\OutletCashTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OutletCashService
{
    /**
     * Get actual APPROVED physical cash available at the outlet.
     * Available Cash = Opening Cash + Approved Cash In - Approved Cash Out.
     * Pending deposits/expenses MUST NOT be subtracted.
     */
    public static function getAvailableCash(int $outletId): float
    {
        $cashIn = OutletCashTransaction::where('outlet_id', $outletId)
            ->where('status', 'APPROVED')
            ->sum('cash_in');

        $cashOut = OutletCashTransaction::where('outlet_id', $outletId)
            ->where('status', 'APPROVED')
            ->sum('cash_out');

        return (float)($cashIn - $cashOut);
    }

    /**
     * Get Today's collection split (Cash, UPI, Card) for an outlet.
     */
    public static function getTodayCollection(int $outletId, ?string $date = null): array
    {
        $targetDate = $date ?: Carbon::today('Asia/Kolkata')->format('Y-m-d');

        // Query Bills for the outlet and date
        $bills = Bill::whereDate('bill_date', $targetDate)
            ->whereIn('status', ['Completed', 'COMPLETED', 'completed']);

        // Filter by store_id or store_name if outlet exists
        $outlet = \App\Models\Outlet::find($outletId);
        if ($outlet) {
            $bills->where(function ($q) use ($outlet) {
                $q->where('store_id', $outlet->id)
                  ->orWhere('store_name', 'like', "%{$outlet->city}%")
                  ->orWhere('store_name', $outlet->store_name);
            });
        }

        $allBills = $bills->get();

        $cash = 0;
        $upi = 0;
        $card = 0;

        foreach ($allBills as $b) {
            $mode = strtolower($b->payment_mode ?: 'cash');
            $net = (float)$b->net_amount;

            if ($mode === 'cash') {
                $cash += $net;
            } elseif ($mode === 'upi') {
                $upi += $net;
            } elseif ($mode === 'card') {
                $card += $net;
            } elseif (($mode === 'split' || $mode === 'multiple') && is_array($b->payment_details)) {
                foreach ($b->payment_details as $k => $v) {
                    if (is_array($v) && isset($v['mode']) && isset($v['amount'])) {
                        $subMode = strtolower($v['mode']);
                        $subAmt = (float)$v['amount'];
                        if ($subMode === 'cash') $cash += $subAmt;
                        elseif ($subMode === 'upi') $upi += $subAmt;
                        elseif ($subMode === 'card') $card += $subAmt;
                    } elseif (is_string($k) && is_numeric($v)) {
                        $subMode = strtolower($k);
                        $subAmt = (float)$v;
                        if ($subMode === 'cash') $cash += $subAmt;
                        elseif ($subMode === 'upi') $upi += $subAmt;
                        elseif ($subMode === 'card') $card += $subAmt;
                    }
                }
            } else {
                $cash += $net;
            }
        }

        return [
            'date' => $targetDate,
            'cash_sales' => $cash,
            'upi_sales' => $upi,
            'card_sales' => $card,
            'total_sales' => $cash + $upi + $card,
        ];
    }

    /**
     * Get Pending Deposit and Expense Totals for an outlet.
     */
    public static function getPendingTotals(int $outletId): array
    {
        $pendingDeposits = OutletCashTransaction::where('outlet_id', $outletId)
            ->where('transaction_type', 'CASH_DEPOSIT')
            ->where('status', 'PENDING')
            ->sum('amount');

        $pendingExpenses = OutletCashTransaction::where('outlet_id', $outletId)
            ->where('transaction_type', 'CASH_EXPENSE')
            ->where('status', 'PENDING')
            ->sum('amount');

        return [
            'pending_deposits' => (float)$pendingDeposits,
            'pending_expenses' => (float)$pendingExpenses,
        ];
    }

    /**
     * Sync completed sale bill into physical outlet cash ledger.
     */
    public static function syncSaleBill(Bill $bill): void
    {
        if (strtoupper($bill->status) !== 'COMPLETED') {
            return;
        }

        // Find outlet ID from store_name or user
        $outlet = null;
        if ($bill->store_id) {
            $outlet = \App\Models\Outlet::find($bill->store_id);
        }
        if (!$outlet && $bill->store_name) {
            $outlet = \App\Models\Outlet::where('store_name', $bill->store_name)
                ->orWhere('city', 'like', "%{$bill->store_name}%")
                ->first();
        }
        if (!$outlet && $bill->creator && $bill->creator->outlet_id) {
            $outlet = \App\Models\Outlet::find($bill->creator->outlet_id);
        }
        if (!$outlet) {
            $outlet = \App\Models\Outlet::first(); // Fallback
        }

        $mode = strtolower($bill->payment_mode ?: 'cash');
        $net = (float)$bill->net_amount;

        $cashIn = 0;
        $upiAmt = 0;
        $cardAmt = 0;

        if ($mode === 'cash') {
            $cashIn = $net;
        } elseif ($mode === 'upi') {
            $upiAmt = $net;
        } elseif ($mode === 'card') {
            $cardAmt = $net;
        } elseif (($mode === 'split' || $mode === 'multiple') && is_array($bill->payment_details)) {
            foreach ($bill->payment_details as $k => $v) {
                if (is_array($v) && isset($v['mode']) && isset($v['amount'])) {
                    $subMode = strtolower($v['mode']);
                    $subAmt = (float)$v['amount'];
                    if ($subMode === 'cash') $cashIn += $subAmt;
                    elseif ($subMode === 'upi') $upiAmt += $subAmt;
                    elseif ($subMode === 'card') $cardAmt += $subAmt;
                } elseif (is_string($k) && is_numeric($v)) {
                    $subMode = strtolower($k);
                    $subAmt = (float)$v;
                    if ($subMode === 'cash') $cashIn += $subAmt;
                    elseif ($subMode === 'upi') $upiAmt += $subAmt;
                    elseif ($subMode === 'card') $cardAmt += $subAmt;
                }
            }
        } else {
            $cashIn = $net;
        }

        $creator = $bill->creator ?: ($bill->created_by ? \App\Models\User::find($bill->created_by) : null);
        $empName = $creator ? $creator->name : 'System';
        $empCode = ($creator && !empty($creator->employee_id)) ? $creator->employee_id : 'EMP-' . str_pad($bill->created_by ?: 1, 4, '0', STR_PAD_LEFT);

        OutletCashTransaction::updateOrCreate(
            [
                'outlet_id' => $outlet->id,
                'transaction_type' => 'CASH_SALE',
                'reference_no' => $bill->bill_no,
            ],
            [
                'amount' => $net,
                'cash_in' => $cashIn,
                'cash_out' => 0,
                'upi_amount' => $upiAmt,
                'card_amount' => $cardAmt,
                'transaction_date' => $bill->bill_date ?: date('Y-m-d'),
                'status' => 'APPROVED', // Sale cash is auto-approved
                'description' => "Cash Sale Bill {$bill->bill_no} (" . strtoupper($mode) . ")",
                'submitted_by' => $bill->created_by ?: 1,
                'submitted_employee_name' => $empName,
                'submitted_employee_code' => $empCode,
                'submitted_at' => $bill->created_at ?: now(),
                'approved_by' => $bill->created_by ?: 1,
                'approved_at' => $bill->created_at ?: now(),
            ]
        );
    }
}
