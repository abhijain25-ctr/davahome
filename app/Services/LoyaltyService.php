<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\BillReturn;
use App\Models\Customer;
use App\Models\CustomerLoyaltyAccount;
use App\Models\LoyaltyPointLedger;
use App\Models\LoyaltySetting;
use App\Models\MembershipTier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LoyaltyService
{
    /**
     * Get or create global customer loyalty account
     */
    public function getOrCreateAccount(int $customerId): CustomerLoyaltyAccount
    {
        if (!Customer::where('id', $customerId)->exists()) {
            throw new \Exception("INVALID CUSTOMER ID: Customer #{$customerId} does not exist in customer master.");
        }

        $account = CustomerLoyaltyAccount::where('customer_id', $customerId)->first();

        if (!$account) {
            $basicTier = MembershipTier::where('code', 'BASIC')->first();
            $account = CustomerLoyaltyAccount::create([
                'customer_id' => $customerId,
                'tier_id' => $basicTier ? $basicTier->id : null,
                'total_spend' => 0.00,
                'total_points_earned' => 0.00,
                'total_points_redeemed' => 0.00,
                'current_balance' => 0.00,
                'last_activity_at' => Carbon::now(),
            ]);
        }

        return $account;
    }

    /**
     * Get Customer Loyalty Info Summary
     */
    public function getAccountInfo(int $customerId): array
    {
        $settings = LoyaltySetting::getActiveSettings();
        if (!$settings->is_enabled) {
            return [
                'is_enabled' => false,
                'current_balance' => 0.00,
                'redeemable_value' => 0.00,
                'tier_name' => 'N/A',
                'total_spend' => 0.00,
            ];
        }

        $account = $this->getOrCreateAccount($customerId);
        $account->load('tier');

        $redeemableValue = $account->current_balance * $settings->redemption_value_per_point;

        return [
            'is_enabled' => true,
            'customer_id' => $customerId,
            'current_balance' => (float) $account->current_balance,
            'redeemable_value' => (float) $redeemableValue,
            'tier_name' => $account->tier ? $account->tier->name : 'BASIC',
            'earn_multiplier' => $account->tier ? (float)$account->tier->earn_multiplier : 1.0,
            'total_spend' => (float) $account->total_spend,
            'total_earned' => (float) $account->total_points_earned,
            'total_redeemed' => (float) $account->total_points_redeemed,
        ];
    }

    /**
     * Calculate points to earn for a given bill amount & customer
     */
    public function calculateEarnPoints(float $billAmount, int $customerId): float
    {
        $settings = LoyaltySetting::getActiveSettings();
        if (!$settings->is_enabled || $billAmount < $settings->min_qualifying_amount) {
            return 0.00;
        }

        $account = $this->getOrCreateAccount($customerId);
        $multiplier = $account->tier ? (float) $account->tier->earn_multiplier : 1.00;

        $basePoints = floor($billAmount / $settings->earn_amount_per_point);
        return round($basePoints * $multiplier, 2);
    }

    /**
     * Process points earning upon completed sale
     */
    public function processSaleEarn(Bill $bill): ?LoyaltyPointLedger
    {
        $settings = LoyaltySetting::getActiveSettings();
        if (!$settings->is_enabled || !$bill->customer_id || $bill->net_amount < $settings->min_qualifying_amount) {
            return null;
        }

        return DB::transaction(function () use ($bill, $settings) {
            // Idempotency check: Ensure points not already earned for this bill
            $existing = LoyaltyPointLedger::where('reference_type', 'BILL')
                ->where('reference_id', $bill->id)
                ->where('type', 'EARN')
                ->first();

            if ($existing) {
                return $existing;
            }

            $account = $this->getOrCreateAccount($bill->customer_id);

            // Update total spend
            $newTotalSpend = $account->total_spend + $bill->net_amount;
            $account->total_spend = $newTotalSpend;

            // Check Tier Advancement
            $newTier = MembershipTier::getTierForTotalSpend($newTotalSpend);
            if ($newTier && (!$account->tier_id || $account->tier_id != $newTier->id)) {
                $account->tier_id = $newTier->id;
                // Optional bonus points on tier advancement
                if ($newTier->bonus_points_on_tier_up > 0) {
                    $bonusPoints = (float) $newTier->bonus_points_on_tier_up;
                    $account->current_balance += $bonusPoints;
                    $account->total_points_earned += $bonusPoints;

                    LoyaltyPointLedger::create([
                        'customer_id' => $bill->customer_id,
                        'outlet_id' => $bill->store_id ?: 1,
                        'type' => 'BONUS',
                        'points' => $bonusPoints,
                        'reference_type' => 'SYSTEM',
                        'reference_id' => $newTier->id,
                        'balance_after' => $account->current_balance,
                        'reason' => "Tier upgrade bonus for reaching {$newTier->name} tier",
                        'created_by' => $bill->created_by ?: 1,
                    ]);
                }
            }

            $multiplier = $account->tier ? (float) $account->tier->earn_multiplier : 1.00;
            $basePoints = floor($bill->net_amount / $settings->earn_amount_per_point);
            $earnedPoints = round($basePoints * $multiplier, 2);

            if ($earnedPoints <= 0) {
                $account->save();
                return null;
            }

            $account->current_balance += $earnedPoints;
            $account->total_points_earned += $earnedPoints;
            $account->last_activity_at = Carbon::now();
            $account->save();

            return LoyaltyPointLedger::create([
                'customer_id' => $bill->customer_id,
                'outlet_id' => $bill->store_id ?: 1,
                'type' => 'EARN',
                'points' => $earnedPoints,
                'reference_type' => 'BILL',
                'reference_id' => $bill->id,
                'balance_after' => $account->current_balance,
                'reason' => "Points earned on Invoice #{$bill->bill_no}",
                'created_by' => $bill->created_by ?: 1,
            ]);
        });
    }

    /**
     * Process points redemption at POS checkout
     */
    public function processSaleRedeem(Bill $bill, float $pointsToRedeem): LoyaltyPointLedger
    {
        $settings = LoyaltySetting::getActiveSettings();
        if (!$settings->is_enabled) {
            throw new \Exception("LOYALTY REDEMPTION BLOCKED: Loyalty program is currently inactive.");
        }

        if ($pointsToRedeem <= 0) {
            throw new \Exception("INVALID REDEMPTION: Points to redeem must be greater than zero.");
        }

        if (!$bill->customer_id) {
            throw new \Exception("INVALID CUSTOMER: Cannot redeem points for walk-in customer without saved customer master.");
        }

        return DB::transaction(function () use ($bill, $pointsToRedeem, $settings) {
            $account = $this->getOrCreateAccount($bill->customer_id);

            if ($account->current_balance < $pointsToRedeem) {
                throw new \Exception("EXCESSIVE REDEMPTION: Customer has {$account->current_balance} points, requested {$pointsToRedeem}.");
            }

            // Check duplicate redemption
            $existing = LoyaltyPointLedger::where('reference_type', 'BILL')
                ->where('reference_id', $bill->id)
                ->where('type', 'REDEEM')
                ->first();

            if ($existing) {
                return $existing;
            }

            $account->current_balance -= $pointsToRedeem;
            $account->total_points_redeemed += $pointsToRedeem;
            $account->last_activity_at = Carbon::now();
            $account->save();

            return LoyaltyPointLedger::create([
                'customer_id' => $bill->customer_id,
                'outlet_id' => $bill->store_id ?: 1,
                'type' => 'REDEEM',
                'points' => -$pointsToRedeem,
                'reference_type' => 'BILL',
                'reference_id' => $bill->id,
                'balance_after' => $account->current_balance,
                'reason' => "Points redeemed on Invoice #{$bill->bill_no}",
                'created_by' => $bill->created_by ?: 1,
            ]);
        });
    }

    /**
     * Process points reversal on full or partial sales return
     */
    public function processReturnReversal(Bill $bill, float $returnedAmount, ?int $returnId = null): ?LoyaltyPointLedger
    {
        if (!$bill->customer_id) return null;

        return DB::transaction(function () use ($bill, $returnedAmount, $returnId) {
            $account = $this->getOrCreateAccount($bill->customer_id);

            // Fetch original earn ledger entry for this bill
            $earnLedger = LoyaltyPointLedger::where('reference_type', 'BILL')
                ->where('reference_id', $bill->id)
                ->where('type', 'EARN')
                ->first();

            if (!$earnLedger || $earnLedger->points <= 0) {
                return null;
            }

            $originalEarnedPoints = (float) $earnLedger->points;
            $originalBillAmount = (float) ($bill->net_amount ?: $bill->total_amount);

            if ($originalBillAmount <= 0) {
                return null;
            }

            // Proportional points calculation
            $reversalRatio = min(1.0, max(0.0, $returnedAmount / $originalBillAmount));
            $pointsToReverse = round($originalEarnedPoints * $reversalRatio, 2);

            if ($pointsToReverse <= 0) {
                return null;
            }

            // Ensure points balance doesn't go below 0 unless configured
            $pointsToReverse = min($account->current_balance, $pointsToReverse);

            $account->current_balance = max(0.00, $account->current_balance - $pointsToReverse);
            $account->total_spend = max(0.00, $account->total_spend - $returnedAmount);
            $account->last_activity_at = Carbon::now();
            $account->save();

            return LoyaltyPointLedger::create([
                'customer_id' => $bill->customer_id,
                'outlet_id' => $bill->store_id ?: 1,
                'type' => 'REVERSAL',
                'points' => -$pointsToReverse,
                'reference_type' => 'RETURN',
                'reference_id' => $returnId ?: $bill->id,
                'balance_after' => $account->current_balance,
                'reason' => "Points reversed due to return on Invoice #{$bill->bill_no} (Returned: ₹" . number_format($returnedAmount, 2) . ")",
                'created_by' => Auth::id() ?: 1,
            ]);
        });
    }

    /**
     * Manual points adjustment by Admin
     */
    public function manualAdjustment(int $customerId, float $points, string $reason, int $outletId = 1, $adminUser = null): LoyaltyPointLedger
    {
        $adminUser = $adminUser ?: Auth::user();

        // Security check: Mandatory Admin Authorization
        if ($adminUser && method_exists($adminUser, 'isAdmin') && !$adminUser->isAdmin()) {
            throw new \Exception("UNAUTHORIZED ACCESS: Only Admin users can perform manual loyalty point adjustments.");
        }

        if (empty(trim($reason))) {
            throw new \Exception("MANUAL ADJUSTMENT BLOCKED: Reason is strictly mandatory for manual loyalty point adjustments.");
        }

        return DB::transaction(function () use ($customerId, $points, $reason, $outletId, $adminUser) {
            $account = $this->getOrCreateAccount($customerId);

            if ($points < 0 && (abs($points) > $account->current_balance)) {
                throw new \Exception("NEGATIVE BALANCE PREVENTED: Cannot deduct {$points} points. Customer current balance is {$account->current_balance}.");
            }

            $account->current_balance += $points;
            if ($points > 0) {
                $account->total_points_earned += $points;
            } else {
                $account->total_points_redeemed += abs($points);
            }
            $account->last_activity_at = Carbon::now();
            $account->save();

            return LoyaltyPointLedger::create([
                'customer_id' => $customerId,
                'outlet_id' => $outletId,
                'type' => 'ADJUSTMENT',
                'points' => $points,
                'reference_type' => 'MANUAL',
                'reference_id' => null,
                'balance_after' => $account->current_balance,
                'reason' => "Manual Admin Adjustment: " . trim($reason),
                'created_by' => $adminUser ? $adminUser->id : 1,
            ]);
        });
    }
}
