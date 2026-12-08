<?php

namespace App\Services;

use App\Models\Outlet;
use App\Models\Bill;
use App\Models\BillReturn;
use App\Models\Product;
use App\Models\FranchiseRoyaltyRule;
use App\Models\FranchiseSettlement;
use App\Models\FranchiseLedger;
use App\Models\FranchiseAuditLog;
use App\Models\FranchisePriceRule;
use App\Models\FranchiseTerritory;
use App\Models\User;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Illuminate\Auth\Access\AuthorizationException;

class FranchiseService
{
    /**
     * Transition Franchise Lifecycle Status safely with audit logging.
     */
    public function transitionStatus(Outlet $outlet, string $targetStatus, ?User $user = null, ?string $reason = null): Outlet
    {
        $targetStatus = strtoupper($targetStatus);

        if (!$outlet->canTransitionStatusTo($targetStatus)) {
            throw new InvalidArgumentException("Invalid franchise status transition from {$outlet->franchise_status} to {$targetStatus}.");
        }

        $oldStatus = $outlet->franchise_status;

        DB::transaction(function () use ($outlet, $oldStatus, $targetStatus, $user, $reason) {
            $outlet->franchise_status = $targetStatus;
            $outlet->save();

            FranchiseAuditLog::create([
                'outlet_id' => $outlet->id,
                'event_type' => 'STATUS_TRANSITION',
                'old_values' => ['franchise_status' => $oldStatus],
                'new_values' => ['franchise_status' => $targetStatus],
                'performed_by' => $user ? $user->id : (auth()->id() ?? 1),
                'reason' => $reason ?? "Status changed to {$targetStatus}",
            ]);
        });

        return $outlet;
    }

    /**
     * Check whether external supplier procurement is allowed for this outlet.
     */
    public function validateProcurementAllowed(Outlet $outlet): bool
    {
        return $outlet->canPerformExternalProcurement();
    }

    /**
     * Calculate effective price for a product at a given franchise outlet.
     * Returns array with price, rule_applied flag, rule_id, rule_type.
     */
    public function getEffectiveFranchisePrice(Outlet $outlet, Product $product, float $defaultPrice, ?string $date = null): array
    {
        if (!$outlet->isFranchise()) {
            return [
                'price' => round($defaultPrice, 2),
                'rule_applied' => false,
                'rule_id' => null,
                'rule_type' => null,
            ];
        }

        $checkDate = $date ? Carbon::parse($date)->toDateString() : now()->toDateString();

        // Search active price rules specific to outlet & product, then outlet global, then global franchise
        $rule = FranchisePriceRule::where('is_active', true)
            ->where(function ($q) use ($outlet) {
                $q->where('outlet_id', $outlet->id)->orWhereNull('outlet_id');
            })
            ->where(function ($q) use ($product) {
                $q->where('product_id', $product->id)->orWhereNull('product_id');
            })
            ->where(function ($q) use ($checkDate) {
                $q->whereNull('effective_from')->orWhere('effective_from', '<=', $checkDate);
            })
            ->where(function ($q) use ($checkDate) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $checkDate);
            })
            ->orderByRaw('outlet_id DESC NULLS LAST')
            ->orderByRaw('product_id DESC NULLS LAST')
            ->orderBy('id', 'desc')
            ->first();

        if (!$rule) {
            return [
                'price' => round($defaultPrice, 2),
                'rule_applied' => false,
                'rule_id' => null,
                'rule_type' => null,
            ];
        }

        $calculatedPrice = $defaultPrice;
        if ($rule->price_type === 'MARKUP_PERCENT') {
            $calculatedPrice = $defaultPrice * (1 + ($rule->override_value / 100.0));
        } else {
            $calculatedPrice = (float) $rule->override_value;
        }

        return [
            'price' => round(max(0.00, $calculatedPrice), 2),
            'rule_applied' => true,
            'rule_id' => $rule->id,
            'rule_type' => $rule->price_type,
        ];
    }

    /**
     * Territory Management - Check range overlaps.
     */
    public function checkTerritoryOverlap(string $pincodeStart, string $pincodeEnd, ?int $excludeId = null): array
    {
        $query = FranchiseTerritory::where('status', 'ACTIVE');
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $overlaps = [];
        $pStart = (int) $pincodeStart;
        $pEnd = (int) $pincodeEnd;

        foreach ($query->get() as $territory) {
            if (!$territory->pincode_start || !$territory->pincode_end) continue;

            $tStart = (int) $territory->pincode_start;
            $tEnd = (int) $territory->pincode_end;

            if (($pStart <= $tEnd) && ($pEnd >= $tStart)) {
                $overlaps[] = [
                    'territory_id' => $territory->id,
                    'name' => $territory->name,
                    'code' => $territory->code,
                    'pincode_start' => $territory->pincode_start,
                    'pincode_end' => $territory->pincode_end,
                    'assigned_outlet' => $territory->assignedOutlet ? $territory->assignedOutlet->store_name : 'Unassigned',
                ];
            }
        }

        return $overlaps;
    }

    /**
     * Agreement Expiry & Internal Alert Generation Engine.
     */
    public function checkAgreementStatus(Outlet $outlet): array
    {
        if (!$outlet->agreement_end_date) {
            return [
                'status' => 'NO_AGREEMENT',
                'days_remaining' => null,
                'alert_generated' => false,
                'message' => 'No agreement end date configured.',
            ];
        }

        $today = Carbon::now('Asia/Kolkata')->startOfDay();
        $endDate = Carbon::parse($outlet->agreement_end_date)->startOfDay();
        $daysRemaining = (int) $today->diffInDays($endDate, false);

        if ($daysRemaining < 0) {
            return [
                'status' => 'EXPIRED',
                'days_remaining' => $daysRemaining,
                'alert_generated' => false,
                'message' => "Franchise agreement expired " . abs($daysRemaining) . " days ago.",
            ];
        }

        if ($daysRemaining <= 30) {
            // Generate Internal Alert Notification if not already generated today
            $existingAlert = Notification::where('type', 'FRANCHISE_AGREEMENT_EXPIRY')
                ->where('outlet_id', $outlet->id)
                ->whereDate('created_at', now()->toDateString())
                ->first();

            $alertCreated = false;
            if (!$existingAlert) {
                Notification::create([
                    'outlet_id' => $outlet->id,
                    'type' => 'FRANCHISE_AGREEMENT_EXPIRY',
                    'title' => 'Agreement Expiry Warning',
                    'message' => "URGENT: Franchise agreement for {$outlet->store_name} expires in {$daysRemaining} days.",
                    'is_read' => false,
                ]);
                $alertCreated = true;
            }

            return [
                'status' => 'NEAR_EXPIRY',
                'days_remaining' => $daysRemaining,
                'alert_generated' => $alertCreated || (bool)$existingAlert,
                'message' => "Franchise agreement expiring soon in {$daysRemaining} days.",
            ];
        }

        return [
            'status' => 'ACTIVE',
            'days_remaining' => $daysRemaining,
            'alert_generated' => false,
            'message' => "Franchise agreement active ({$daysRemaining} days remaining).",
        ];
    }

    /**
     * Renew Franchise Agreement.
     */
    public function renewAgreement(Outlet $outlet, string $newEndDate, ?float $renewalFee = null, ?User $user = null): Outlet
    {
        $oldEnd = $outlet->agreement_end_date ? $outlet->agreement_end_date->toDateString() : null;

        DB::transaction(function () use ($outlet, $newEndDate, $renewalFee, $user, $oldEnd) {
            $outlet->agreement_end_date = $newEndDate;
            $outlet->renewal_date = now()->toDateString();
            if ($outlet->franchise_status === 'EXPIRED') {
                $outlet->franchise_status = 'ACTIVE';
            }
            $outlet->save();

            FranchiseAuditLog::create([
                'outlet_id' => $outlet->id,
                'event_type' => 'AGREEMENT_RENEWAL',
                'old_values' => ['agreement_end_date' => $oldEnd],
                'new_values' => ['agreement_end_date' => $newEndDate, 'renewal_fee' => $renewalFee],
                'performed_by' => $user ? $user->id : (auth()->id() ?? 1),
                'reason' => "Agreement renewed until {$newEndDate}",
            ]);

            if ($renewalFee && $renewalFee > 0) {
                $lastLedger = FranchiseLedger::where('outlet_id', $outlet->id)->latest('id')->first();
                $curBal = $lastLedger ? (float)$lastLedger->balance_after : 0.00;

                FranchiseLedger::create([
                    'outlet_id' => $outlet->id,
                    'type' => 'FEE_INVOICE',
                    'amount' => $renewalFee,
                    'balance_after' => round($curBal + $renewalFee, 2),
                    'reference_type' => 'AgreementRenewal',
                    'reference_id' => $outlet->id,
                    'reason' => "Renewal Fee for extension to {$newEndDate}",
                    'created_by' => $user ? $user->id : (auth()->id() ?? 1),
                ]);
            }
        });

        return $outlet;
    }

    /**
     * Calculate royalty metrics for a given period.
     */
    public function calculatePeriodRoyalty(Outlet $outlet, string $startDate, string $endDate): array
    {
        // 1. Fetch active royalty rule
        $rule = $outlet->activeRoyaltyRule ?? FranchiseRoyaltyRule::where('outlet_id', $outlet->id)->where('is_active', true)->first();
        $rate = $rule ? (float)$rule->royalty_percentage : 3.00;
        $fixedFee = $rule ? (float)$rule->fixed_monthly_fee : 0.00;
        $calcBase = $rule ? $rule->calculation_base : 'TAXABLE_SALES';

        // 2. Fetch bills in date range (exclude CANCELLED, HOLD, DRAFT)
        $bills = Bill::where('store_id', $outlet->id)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->whereNotIn('status', ['CANCELLED', 'HOLD', 'DRAFT'])
            ->get();

        $grossSales = 0.00;
        foreach ($bills as $bill) {
            if ($calcBase === 'TAXABLE_SALES') {
                $grossSales += ((float)$bill->net_amount - (float)$bill->gst_amount);
            } else {
                $grossSales += (float)$bill->net_amount;
            }
        }

        // 3. Fetch returns in date range
        $billIds = $bills->pluck('id');
        $returnsAmount = (float) BillReturn::whereIn('bill_id', $billIds)
            ->whereBetween('return_date', [$startDate, $endDate])
            ->sum('refund_amount');

        $eligibleSalesBase = max(0.00, $grossSales - $returnsAmount);
        $calculatedRoyalty = round(($eligibleSalesBase * ($rate / 100.0)) + $fixedFee, 2);

        return [
            'outlet_id' => $outlet->id,
            'period_start' => $startDate,
            'period_end' => $endDate,
            'gross_sales' => round($grossSales, 2),
            'returns_amount' => round($returnsAmount, 2),
            'eligible_sales_base' => round($eligibleSalesBase, 2),
            'royalty_rate_applied' => $rate,
            'fixed_monthly_fee' => $fixedFee,
            'calculation_base' => $calcBase,
            'royalty_amount_calculated' => $calculatedRoyalty,
        ];
    }

    /**
     * Generate or update a Franchise Settlement record and update ledger.
     */
    public function generateSettlement(Outlet $outlet, string $periodName, string $startDate, string $endDate, ?User $user = null): FranchiseSettlement
    {
        // Check for existing settlement for this period
        $existing = FranchiseSettlement::where('outlet_id', $outlet->id)
            ->where('period_name', $periodName)
            ->first();

        if ($existing) {
            throw new InvalidArgumentException("Settlement for period {$periodName} already exists (Status: {$existing->status}). Duplicate settlement generation blocked.");
        }

        $metrics = $this->calculatePeriodRoyalty($outlet, $startDate, $endDate);

        return DB::transaction(function () use ($outlet, $periodName, $startDate, $endDate, $metrics, $user) {
            $settlement = FranchiseSettlement::updateOrCreate(
                [
                    'outlet_id' => $outlet->id,
                    'period_name' => $periodName,
                ],
                [
                    'period_start' => $startDate,
                    'period_end' => $endDate,
                    'gross_sales' => $metrics['gross_sales'],
                    'returns_amount' => $metrics['returns_amount'],
                    'eligible_sales_base' => $metrics['eligible_sales_base'],
                    'royalty_rate_applied' => $metrics['royalty_rate_applied'],
                    'royalty_amount_calculated' => $metrics['royalty_amount_calculated'],
                    'adjustments_amount' => 0.00,
                    'total_payable' => $metrics['royalty_amount_calculated'],
                    'outstanding_amount' => $metrics['royalty_amount_calculated'],
                    'status' => 'CALCULATED',
                    'approved_by' => $user ? $user->id : null,
                    'approved_at' => $user ? now() : null,
                ]
            );

            // Fetch previous balance
            $lastLedger = FranchiseLedger::where('outlet_id', $outlet->id)->latest('id')->first();
            $currentBalance = $lastLedger ? (float)$lastLedger->balance_after : 0.00;
            $newBalance = $currentBalance + $settlement->total_payable;

            // Record append-only ledger entry if not already logged for this settlement
            $existingLedger = FranchiseLedger::where('outlet_id', $outlet->id)
                ->where('reference_type', 'FranchiseSettlement')
                ->where('reference_id', $settlement->id)
                ->first();

            if (!$existingLedger && $settlement->total_payable > 0) {
                FranchiseLedger::create([
                    'outlet_id' => $outlet->id,
                    'type' => 'ROYALTY_DEBIT',
                    'amount' => $settlement->total_payable,
                    'balance_after' => $newBalance,
                    'reference_type' => 'FranchiseSettlement',
                    'reference_id' => $settlement->id,
                    'reason' => "Royalty Debit for period {$periodName}",
                    'created_by' => $user ? $user->id : (auth()->id() ?? 1),
                ]);
            }

            return $settlement;
        });
    }

    /**
     * Controlled Reversal / Adjustment of Closed Settlement.
     */
    public function recalculateSettlement(FranchiseSettlement $settlement, User $adminUser, string $reason): FranchiseSettlement
    {
        if (strtolower($adminUser->role ?? '') !== 'admin' && strtolower($adminUser->role ?? '') !== 'superadmin') {
            throw new AuthorizationException("Only System Admin can trigger settlement recalculation / reversal.");
        }

        if (empty(trim($reason))) {
            throw new InvalidArgumentException("An explicit audit reason is required for settlement recalculation.");
        }

        return DB::transaction(function () use ($settlement, $adminUser, $reason) {
            $oldValues = $settlement->toArray();

            // Re-calculate metrics
            $metrics = $this->calculatePeriodRoyalty($settlement->outlet, $settlement->period_start->toDateString(), $settlement->period_end->toDateString());

            $settlement->gross_sales = $metrics['gross_sales'];
            $settlement->returns_amount = $metrics['returns_amount'];
            $settlement->eligible_sales_base = $metrics['eligible_sales_base'];
            $settlement->royalty_amount_calculated = $metrics['royalty_amount_calculated'];
            $settlement->total_payable = round($metrics['royalty_amount_calculated'] + $settlement->adjustments_amount, 2);
            $settlement->outstanding_amount = max(0.00, round($settlement->total_payable - $settlement->paid_amount, 2));
            $settlement->save();

            FranchiseAuditLog::create([
                'outlet_id' => $settlement->outlet_id,
                'event_type' => 'SETTLEMENT_RECALCULATION',
                'old_values' => $oldValues,
                'new_values' => $settlement->toArray(),
                'performed_by' => $adminUser->id,
                'reason' => $reason,
            ]);

            return $settlement;
        });
    }

    /**
     * Record payment received from franchise for a settlement.
     */
    public function recordSettlementPayment(FranchiseSettlement $settlement, float $amount, string $paymentMode = 'BANK_TRANSFER', ?string $reason = null, ?User $user = null): FranchiseLedger
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException("Payment amount must be greater than zero.");
        }

        if ($amount > (float)$settlement->outstanding_amount + 0.001) {
            throw new InvalidArgumentException("Payment amount (₹{$amount}) exceeds outstanding balance of ₹{$settlement->outstanding_amount}. Duplicate or negative outstanding payment blocked.");
        }

        return DB::transaction(function () use ($settlement, $amount, $paymentMode, $reason, $user) {
            $settlement->paid_amount = round((float)$settlement->paid_amount + $amount, 2);
            $settlement->outstanding_amount = max(0.00, round((float)$settlement->total_payable - $settlement->paid_amount, 2));

            if ($settlement->outstanding_amount <= 0) {
                $settlement->status = 'PAID';
            } else {
                $settlement->status = 'PARTIALLY_PAID';
            }
            $settlement->save();

            // Append to FranchiseLedger
            $lastLedger = FranchiseLedger::where('outlet_id', $settlement->outlet_id)->latest('id')->first();
            $currentBalance = $lastLedger ? (float)$lastLedger->balance_after : 0.00;
            $newBalance = round($currentBalance - $amount, 2);

            return FranchiseLedger::create([
                'outlet_id' => $settlement->outlet_id,
                'type' => 'PAYMENT_RECEIVED',
                'amount' => $amount,
                'balance_after' => $newBalance,
                'reference_type' => 'FranchiseSettlement',
                'reference_id' => $settlement->id,
                'reason' => $reason ?? "Payment via {$paymentMode} for period {$settlement->period_name}",
                'created_by' => $user ? $user->id : (auth()->id() ?? 1),
            ]);
        });
    }

    /**
     * Authorize user access to a specific franchise.
     */
    public function authorizeFranchiseAccess(User $user, Outlet $outlet): bool
    {
        if (strtolower($user->role ?? '') === 'admin' || strtolower($user->role ?? '') === 'superadmin') {
            return true;
        }

        return (int)$user->outlet_id === (int)$outlet->id;
    }

    /**
     * Helper to resolve scoped outlet ID for reports & queries.
     */
    public function resolveScopedOutletId(User $user, ?int $requestedOutletId = null): ?int
    {
        if (strtolower($user->role ?? '') === 'admin' || strtolower($user->role ?? '') === 'superadmin') {
            return $requestedOutletId;
        }

        if ($requestedOutletId && (int)$requestedOutletId !== (int)$user->outlet_id) {
            throw new AuthorizationException("Forbidden: You cannot access reporting data for another outlet.");
        }

        return (int)$user->outlet_id;
    }

    // =========================================================================
    // FRANCHISE REPORTS ENGINE (10 Dedicated Reports)
    // =========================================================================

    public function generateFranchiseSalesReport(User $user, ?int $outletId = null, ?string $startDate = null, ?string $endDate = null)
    {
        $scopedId = $this->resolveScopedOutletId($user, $outletId);
        $query = Bill::with('outlet')->whereHas('outlet', function ($q) {
            $q->where('store_type', 'Franchise');
        });

        if ($scopedId) {
            $query->where('store_id', $scopedId);
        }
        if ($startDate && $endDate) {
            $query->whereBetween('bill_date', [$startDate, $endDate]);
        }

        return $query->orderBy('bill_date', 'desc')->get();
    }

    public function generateFranchisePurchaseReport(User $user, ?int $outletId = null, ?string $startDate = null, ?string $endDate = null)
    {
        $scopedId = $this->resolveScopedOutletId($user, $outletId);
        $query = PurchaseOrder::with(['outlet', 'items'])->whereHas('outlet', function ($q) {
            $q->where('store_type', 'Franchise');
        });

        if ($scopedId) {
            $query->where('outlet_id', $scopedId);
        }
        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        return $query->orderBy('id', 'desc')->get();
    }

    public function generateRoyaltyReport(User $user, ?int $outletId = null, ?string $startDate = null, ?string $endDate = null)
    {
        $scopedId = $this->resolveScopedOutletId($user, $outletId);
        $query = FranchiseSettlement::with('outlet');

        if ($scopedId) {
            $query->where('outlet_id', $scopedId);
        }
        if ($startDate && $endDate) {
            $query->whereBetween('period_start', [$startDate, $endDate]);
        }

        return $query->orderBy('id', 'desc')->get();
    }

    public function generateSettlementReport(User $user, ?int $outletId = null, ?string $startDate = null, ?string $endDate = null)
    {
        return $this->generateRoyaltyReport($user, $outletId, $startDate, $endDate);
    }

    public function generateOutstandingReport(User $user, ?int $outletId = null)
    {
        $scopedId = $this->resolveScopedOutletId($user, $outletId);
        $query = FranchiseSettlement::with('outlet')->where('outstanding_amount', '>', 0);

        if ($scopedId) {
            $query->where('outlet_id', $scopedId);
        }

        return $query->orderBy('outstanding_amount', 'desc')->get();
    }

    public function generateProcurementComplianceReport(User $user, ?int $outletId = null)
    {
        $scopedId = $this->resolveScopedOutletId($user, $outletId);
        $query = Outlet::franchise();

        if ($scopedId) {
            $query->where('id', $scopedId);
        }

        $outlets = $query->get();
        $report = [];

        foreach ($outlets as $out) {
            $indentsCount = PurchaseOrder::where('outlet_id', $out->id)->count();
            $externalProcurementBlocked = $out->isMandatoryProcurement();
            $report[] = [
                'outlet_id' => $out->id,
                'store_code' => $out->store_code,
                'store_name' => $out->store_name,
                'mandatory_procurement' => $out->mandatory_procurement,
                'indents_submitted' => $indentsCount,
                'compliance_status' => $externalProcurementBlocked ? '100% COMPLIANT (Central Mandate)' : 'SELF_SOURCED',
            ];
        }

        return $report;
    }

    public function generateTerritoryReport(User $user)
    {
        if (strtolower($user->role ?? '') !== 'admin' && strtolower($user->role ?? '') !== 'superadmin') {
            throw new AuthorizationException("Forbidden: Only admin can access territory report.");
        }

        return FranchiseTerritory::with('assignedOutlet')->orderBy('name')->get();
    }

    public function generateAgreementExpiryReport(User $user)
    {
        if (strtolower($user->role ?? '') !== 'admin' && strtolower($user->role ?? '') !== 'superadmin') {
            throw new AuthorizationException("Forbidden: Only admin can access agreement expiry report.");
        }

        $franchises = Outlet::franchise()->get();
        $report = [];
        foreach ($franchises as $out) {
            $statusInfo = $this->checkAgreementStatus($out);
            $report[] = [
                'outlet_id' => $out->id,
                'store_name' => $out->store_name,
                'franchise_code' => $out->franchise_code,
                'agreement_start_date' => $out->agreement_start_date ? $out->agreement_start_date->toDateString() : null,
                'agreement_end_date' => $out->agreement_end_date ? $out->agreement_end_date->toDateString() : null,
                'status' => $statusInfo['status'],
                'days_remaining' => $statusInfo['days_remaining'],
                'message' => $statusInfo['message'],
            ];
        }

        return $report;
    }

    public function generateFranchiseReturnsReport(User $user, ?int $outletId = null, ?string $startDate = null, ?string $endDate = null)
    {
        $scopedId = $this->resolveScopedOutletId($user, $outletId);
        $query = BillReturn::with('bill.outlet')->whereHas('bill.outlet', function ($q) {
            $q->where('store_type', 'Franchise');
        });

        if ($scopedId) {
            $query->whereHas('bill', function ($q) use ($scopedId) {
                $q->where('store_id', $scopedId);
            });
        }
        if ($startDate && $endDate) {
            $query->whereBetween('return_date', [$startDate, $endDate]);
        }

        return $query->orderBy('return_date', 'desc')->get();
    }

    public function generateFranchiseMarginReport(User $user, ?int $outletId = null, ?string $startDate = null, ?string $endDate = null)
    {
        $scopedId = $this->resolveScopedOutletId($user, $outletId);
        $bills = $this->generateFranchiseSalesReport($user, $scopedId, $startDate, $endDate);

        $totalSales = $bills->sum('net_amount');
        $totalTaxable = $bills->sum(function ($b) {
            return $b->net_amount - $b->gst_amount;
        });

        return [
            'total_bills' => $bills->count(),
            'total_sales' => round($totalSales, 2),
            'total_taxable_sales' => round($totalTaxable, 2),
            'estimated_margin_amount' => round($totalTaxable * 0.20, 2), // Standard 20% pharmacy retail margin
            'margin_percentage' => 20.00,
        ];
    }
}
