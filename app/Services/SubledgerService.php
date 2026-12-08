<?php

namespace App\Services;

use App\Models\CustomerLedger;
use App\Models\SupplierLedger;
use App\Models\Bill;
use App\Models\BillReturn;
use App\Models\Purchase;
use App\Models\AdminReturn;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubledgerService
{
    // =========================================================
    // CUSTOMER RECEIVABLE (AR) SUBLEDGER
    // =========================================================

    public static function getCustomerOutstanding(int $customerId, ?int $outletId = null): float
    {
        $query = CustomerLedger::where('customer_id', $customerId);
        if ($outletId) {
            $query->where('outlet_id', $outletId);
        }
        $debits = (float) $query->sum('debit');
        $credits = (float) $query->sum('credit');
        return round(max(0, $debits - $credits), 2);
    }

    public static function recordCustomerCreditSale(Bill $bill): CustomerLedger
    {
        return DB::transaction(function () use ($bill) {
            $outletId = $bill->store_id ?: 1;
            $customerId = $bill->customer_id ?: 1;
            $amount = (float) $bill->net_amount;

            $prevOut = self::getCustomerOutstanding($customerId, $outletId);
            $newOut = round($prevOut + $amount, 2);

            return CustomerLedger::create([
                'customer_id' => $customerId,
                'outlet_id' => $outletId,
                'transaction_date' => $bill->bill_date ?: date('Y-m-d'),
                'transaction_type' => 'SALE_CREDIT',
                'reference_type' => 'Bill',
                'reference_id' => $bill->id,
                'reference_no' => $bill->bill_no,
                'debit' => $amount,
                'credit' => 0.00,
                'running_balance' => $newOut,
                'payment_mode' => 'Credit',
                'created_by' => $bill->created_by ?: 1,
                'notes' => "Credit Sale Bill {$bill->bill_no}",
            ]);
        });
    }

    public static function recordCustomerReceipt(
        int $customerId,
        int $outletId,
        float $amount,
        string $paymentMode = 'Cash',
        ?string $refNo = null,
        ?string $notes = null,
        ?int $userId = null
    ): CustomerLedger {
        return DB::transaction(function () use ($customerId, $outletId, $amount, $paymentMode, $refNo, $notes, $userId) {
            $outstanding = self::getCustomerOutstanding($customerId, $outletId);
            if ($amount > $outstanding) {
                throw new \InvalidArgumentException("Receipt amount (₹{$amount}) cannot exceed current customer outstanding (₹{$outstanding}).");
            }

            $newOut = round($outstanding - $amount, 2);
            $receiptRef = $refNo ?: 'REC-' . date('Ymd') . '-' . str_pad(CustomerLedger::where('transaction_type', 'CUSTOMER_RECEIPT')->count() + 1, 4, '0', STR_PAD_LEFT);

            return CustomerLedger::create([
                'customer_id' => $customerId,
                'outlet_id' => $outletId,
                'transaction_date' => date('Y-m-d'),
                'transaction_type' => 'CUSTOMER_RECEIPT',
                'reference_type' => 'CustomerReceipt',
                'reference_no' => $receiptRef,
                'debit' => 0.00,
                'credit' => $amount,
                'running_balance' => $newOut,
                'payment_mode' => $paymentMode,
                'created_by' => $userId ?: 1,
                'notes' => $notes ?: "Customer Receipt Payment ({$paymentMode})",
            ]);
        });
    }

    public static function recordCustomerSalesReturn(BillReturn $billReturn): CustomerLedger
    {
        return DB::transaction(function () use ($billReturn) {
            $bill = $billReturn->bill;
            $outletId = $bill ? ($bill->store_id ?: 1) : 1;
            $customerId = $bill ? ($bill->customer_id ?: 1) : 1;
            $amount = (float) $billReturn->refund_amount;

            $prevOut = self::getCustomerOutstanding($customerId, $outletId);
            $newOut = round(max(0, $prevOut - $amount), 2);

            return CustomerLedger::create([
                'customer_id' => $customerId,
                'outlet_id' => $outletId,
                'transaction_date' => $billReturn->return_date ?: date('Y-m-d'),
                'transaction_type' => 'SALES_RETURN',
                'reference_type' => 'BillReturn',
                'reference_id' => $billReturn->id,
                'reference_no' => $billReturn->return_no,
                'debit' => 0.00,
                'credit' => $amount,
                'running_balance' => $newOut,
                'payment_mode' => $billReturn->payment_mode ?: 'Cash',
                'created_by' => $billReturn->created_by ?: 1,
                'notes' => "Sales Return Adjustment for {$billReturn->return_no}",
            ]);
        });
    }

    public static function getCustomerAging(int $customerId, ?int $outletId = null): array
    {
        $today = Carbon::today('Asia/Kolkata');
        $query = CustomerLedger::where('customer_id', $customerId)
            ->where('debit', '>', 0);
        if ($outletId) {
            $query->where('outlet_id', $outletId);
        }

        $debitTxns = $query->get();
        $totalCredits = (float) CustomerLedger::where('customer_id', $customerId)
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->sum('credit');

        $current = 0; // 0-30 days
        $days31_60 = 0;
        $days61_90 = 0;
        $days90Plus = 0;

        $unappliedCredit = $totalCredits;

        foreach ($debitTxns as $tx) {
            $amt = (float) $tx->debit;
            if ($unappliedCredit >= $amt) {
                $unappliedCredit -= $amt;
                continue;
            } else {
                $amt -= $unappliedCredit;
                $unappliedCredit = 0;
            }

            $txDate = Carbon::parse($tx->transaction_date);
            $ageDays = $txDate->diffInDays($today);

            if ($ageDays <= 30) {
                $current += $amt;
            } elseif ($ageDays <= 60) {
                $days31_60 += $amt;
            } elseif ($ageDays <= 90) {
                $days61_90 += $amt;
            } else {
                $days90Plus += $amt;
            }
        }

        return [
            'current_0_30' => round($current, 2),
            'days_31_60' => round($days31_60, 2),
            'days_61_90' => round($days61_90, 2),
            'days_90_plus' => round($days90Plus, 2),
            'total_outstanding' => round($current + $days31_60 + $days61_90 + $days90Plus, 2),
        ];
    }

    // =========================================================
    // SUPPLIER PAYABLE (AP) SUBLEDGER
    // =========================================================

    public static function getSupplierOutstanding(int $supplierId, ?int $outletId = null): float
    {
        $query = SupplierLedger::where('supplier_id', $supplierId);
        if ($outletId) {
            $query->where('outlet_id', $outletId);
        }
        $credits = (float) $query->sum('credit'); // Purchases increase payable
        $debits = (float) $query->sum('debit');   // Payments & Returns decrease payable
        return round(max(0, $credits - $debits), 2);
    }

    public static function recordSupplierPurchaseCredit(Purchase $purchase): SupplierLedger
    {
        return DB::transaction(function () use ($purchase) {
            $outletId = 1; // Central Warehouse
            $supplierId = $purchase->supplier_id;
            $amount = (float) $purchase->net_amount;

            $prevPayable = self::getSupplierOutstanding($supplierId, $outletId);
            $newPayable = round($prevPayable + $amount, 2);

            return SupplierLedger::create([
                'supplier_id' => $supplierId,
                'outlet_id' => $outletId,
                'transaction_date' => $purchase->invoice_date ?: date('Y-m-d'),
                'transaction_type' => 'PURCHASE_CREDIT',
                'reference_type' => 'Purchase',
                'reference_id' => $purchase->id,
                'reference_no' => $purchase->purchase_no,
                'debit' => 0.00,
                'credit' => $amount,
                'running_balance' => $newPayable,
                'payment_mode' => 'Credit',
                'created_by' => $purchase->created_by ?: 1,
                'notes' => "Purchase Entry {$purchase->purchase_no} (Inv #{$purchase->invoice_no})",
            ]);
        });
    }

    public static function recordSupplierPayment(
        int $supplierId,
        int $outletId,
        float $amount,
        string $paymentMode = 'Bank Transfer',
        ?string $refNo = null,
        ?string $notes = null,
        ?int $userId = null
    ): SupplierLedger {
        return DB::transaction(function () use ($supplierId, $outletId, $amount, $paymentMode, $refNo, $notes, $userId) {
            $payable = self::getSupplierOutstanding($supplierId, $outletId);
            if ($amount > $payable) {
                throw new \InvalidArgumentException("Payment amount (₹{$amount}) cannot exceed current supplier payable (₹{$payable}).");
            }

            $newPayable = round($payable - $amount, 2);
            $pmtRef = $refNo ?: 'PMT-' . date('Ymd') . '-' . str_pad(SupplierLedger::where('transaction_type', 'SUPPLIER_PAYMENT')->count() + 1, 4, '0', STR_PAD_LEFT);

            return SupplierLedger::create([
                'supplier_id' => $supplierId,
                'outlet_id' => $outletId,
                'transaction_date' => date('Y-m-d'),
                'transaction_type' => 'SUPPLIER_PAYMENT',
                'reference_type' => 'SupplierPayment',
                'reference_no' => $pmtRef,
                'debit' => $amount,
                'credit' => 0.00,
                'running_balance' => $newPayable,
                'payment_mode' => $paymentMode,
                'created_by' => $userId ?: 1,
                'notes' => $notes ?: "Supplier Payment ({$paymentMode})",
            ]);
        });
    }

    public static function recordSupplierPurchaseReturn(AdminReturn $adminReturn): SupplierLedger
    {
        return DB::transaction(function () use ($adminReturn) {
            $outletId = $adminReturn->outlet_id ?: 1;
            $supplierId = $adminReturn->supplier_id;
            $amount = (float) $adminReturn->total_amount;

            $prevPayable = self::getSupplierOutstanding($supplierId, $outletId);
            $newPayable = round(max(0, $prevPayable - $amount), 2);

            return SupplierLedger::create([
                'supplier_id' => $supplierId,
                'outlet_id' => $outletId,
                'transaction_date' => $adminReturn->return_date ?: date('Y-m-d'),
                'transaction_type' => 'PURCHASE_RETURN',
                'reference_type' => 'AdminReturn',
                'reference_id' => $adminReturn->id,
                'reference_no' => $adminReturn->return_no,
                'debit' => $amount,
                'credit' => 0.00,
                'running_balance' => $newPayable,
                'payment_mode' => 'Debit Note',
                'created_by' => $adminReturn->submitted_by ?: 1,
                'notes' => "Purchase Return Debit Note {$adminReturn->return_no}",
            ]);
        });
    }

    public static function getSupplierAging(int $supplierId, ?int $outletId = null): array
    {
        $today = Carbon::today('Asia/Kolkata');
        $query = SupplierLedger::where('supplier_id', $supplierId)
            ->where('credit', '>', 0);
        if ($outletId) {
            $query->where('outlet_id', $outletId);
        }

        $creditTxns = $query->get();
        $totalDebits = (float) SupplierLedger::where('supplier_id', $supplierId)
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->sum('debit');

        $current = 0;
        $days31_60 = 0;
        $days61_90 = 0;
        $days90Plus = 0;

        $unappliedDebit = $totalDebits;

        foreach ($creditTxns as $tx) {
            $amt = (float) $tx->credit;
            if ($unappliedDebit >= $amt) {
                $unappliedDebit -= $amt;
                continue;
            } else {
                $amt -= $unappliedDebit;
                $unappliedDebit = 0;
            }

            $txDate = Carbon::parse($tx->transaction_date);
            $ageDays = $txDate->diffInDays($today);

            if ($ageDays <= 30) {
                $current += $amt;
            } elseif ($ageDays <= 60) {
                $days31_60 += $amt;
            } elseif ($ageDays <= 90) {
                $days61_90 += $amt;
            } else {
                $days90Plus += $amt;
            }
        }

        return [
            'current_0_30' => round($current, 2),
            'days_31_60' => round($days31_60, 2),
            'days_61_90' => round($days61_90, 2),
            'days_90_plus' => round($days90Plus, 2),
            'total_payable' => round($current + $days31_60 + $days61_90 + $days90Plus, 2),
        ];
    }
}
