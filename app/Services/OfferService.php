<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Bill;
use App\Models\Offer;
use App\Models\OfferRule;
use App\Models\OfferUsage;
use App\Models\Product;
use Carbon\Carbon;

class OfferService
{
    /**
     * Evaluate & Return Applicable Promotional Free Product Rewards for an Outlet and Cart Total.
     * Enforces:
     * 1. Outlet Isolation: bill.outlet_id == offer.outlet_id (or offer_outlets)
     * 2. Validity & Active status
     * 3. Multi-Rule Thresholds & Highest Tier selection (when stacking OFF)
     * 4. Stock Safety Check at target outlet
     * 5. Fixed Customer Price = ₹0.00
     */
    public static function evaluatePromotionalOffers(int $outletId, float $cartTotal): array
    {
        $now = Carbon::now('Asia/Kolkata');

        $activeOffers = Offer::with(['outlets', 'rules.freeProduct.batches', 'freeProduct.batches'])
            ->where('status', 'ACTIVE')
            ->where('start_at', '<=', $now)
            ->where('end_at', '>=', $now)
            ->get();

        $appliedRewards = [];

        foreach ($activeOffers as $offer) {
            // Strict Outlet Matching Check
            $isMatchingOutlet = false;
            if ($offer->outlet_id) {
                $isMatchingOutlet = ((int)$offer->outlet_id === (int)$outletId);
            } else {
                $outletIds = $offer->outlets->pluck('id')->toArray();
                $isMatchingOutlet = !empty($outletIds) && in_array($outletId, $outletIds);
            }

            if (!$isMatchingOutlet) {
                continue;
            }

            // FREE PRODUCT TYPE OFFERS
            if (in_array($offer->offer_type, ['FREE_PRODUCT', 'FREE_PRODUCT_BILL_VALUE'])) {
                $qualifyingRules = [];

                if ($offer->rules->count() > 0) {
                    foreach ($offer->rules as $rule) {
                        if ($cartTotal >= (float)$rule->minimum_bill_value && $rule->freeProduct) {
                            $stock = $rule->freeProduct->saleableStock();
                            if ($stock >= ($rule->free_quantity ?: 1)) {
                                $qualifyingRules[] = $rule;
                            }
                        }
                    }
                } elseif ($cartTotal >= (float)$offer->minimum_bill_value && $offer->freeProduct) {
                    $stock = $offer->freeProduct->saleableStock();
                    if ($stock >= ($offer->free_quantity ?: 1)) {
                        // Synthetic rule from root offer
                        $ruleObj = new OfferRule([
                            'offer_id' => $offer->id,
                            'minimum_bill_value' => $offer->minimum_bill_value,
                            'free_product_id' => $offer->free_product_id,
                            'free_quantity' => $offer->free_quantity ?: 1,
                        ]);
                        $ruleObj->setRelation('freeProduct', $offer->freeProduct);
                        $qualifyingRules[] = $ruleObj;
                    }
                }

                if (empty($qualifyingRules)) {
                    continue;
                }

                // If stacking OFF: pick highest threshold rule ONLY
                if (!$offer->allow_stacking) {
                    usort($qualifyingRules, function ($a, $b) {
                        return $b->minimum_bill_value <=> $a->minimum_bill_value;
                    });
                    $selectedRules = [$qualifyingRules[0]];
                } else {
                    $selectedRules = $qualifyingRules;
                }

                foreach ($selectedRules as $rule) {
                    $p = $rule->freeProduct;
                    $firstBatch = $p->batches->where('stock_qty', '>', 0)->first();
                    $mrp = $firstBatch ? (float)$firstBatch->mrp : (float)($p->mrp ?? 0);
                    if ($mrp <= 0) $mrp = (float)($p->mrp ?? 100);

                    $appliedRewards[] = [
                        'offer_id' => $offer->id,
                        'rule_id' => $rule->id ?? null,
                        'offer_name' => $offer->name,
                        'minimum_bill_value' => (float)$rule->minimum_bill_value,
                        'product_id' => $p->id,
                        'product_name' => $p->name,
                        'brand_name' => $p->brand_name ?? $p->brand ?? '',
                        'composition' => $p->composition ?? $p->salt_composition ?? '',
                        'pack_size' => $p->pack_size ?? '1x1 Unit',
                        'mrp' => $mrp,
                        'free_quantity' => (int)($rule->free_quantity ?: 1),
                        'selling_price' => 0.00,
                        'total_amount' => 0.00,
                        'is_promotional_free_item' => true,
                    ];
                }
            }
        }

        return $appliedRewards;
    }

    /**
     * Get Active Eligible Offers for a specific Outlet and Cart Value (Legacy helper preserved).
     */
    public static function getEligibleOffers(int $outletId, float $cartTotal): array
    {
        $now = Carbon::now('Asia/Kolkata');

        $activeOffers = Offer::with(['outlets', 'rules.freeProduct', 'freeProduct'])
            ->where('status', 'ACTIVE')
            ->where('start_at', '<=', $now)
            ->where('end_at', '>=', $now)
            ->get();

        $eligible = [];

        foreach ($activeOffers as $offer) {
            $isMatchingOutlet = false;
            if ($offer->outlet_id) {
                $isMatchingOutlet = ((int)$offer->outlet_id === (int)$outletId);
            } else {
                $outletIds = $offer->outlets->pluck('id')->toArray();
                $isMatchingOutlet = !empty($outletIds) && in_array($outletId, $outletIds);
            }

            if (!$isMatchingOutlet) continue;

            $minVal = (float)$offer->minimum_bill_value;
            if ($offer->rules->count() > 0) {
                $minVal = (float)$offer->rules->min('minimum_bill_value');
            }

            if ($cartTotal >= $minVal) {
                $eligible[] = $offer;
            }
        }

        return $eligible;
    }

    /**
     * Calculate Promotional Discount Amount for a Cart.
     */
    public static function calculatePromotionalDiscount(Offer $offer, float $qualifyingTotal): float
    {
        if ($offer->offer_type === 'EXTRA_DISCOUNT_PERCENT') {
            $discount = ($qualifyingTotal * (float)$offer->discount_percent) / 100;
            if ($offer->maximum_discount && $discount > $offer->maximum_discount) {
                $discount = (float)$offer->maximum_discount;
            }
            return round($discount, 2);
        }

        if ($offer->offer_type === 'EXTRA_DISCOUNT_FLAT') {
            return min($qualifyingTotal, (float)$offer->discount_amount);
        }

        return 0.00;
    }

    /**
     * Record Offer Usage Snapshot and Deduct Free Product Stock on Finalized Sale.
     * CRITICAL: Free Product Stock decreases ONLY upon sale completion!
     */
    public static function processFinalizedSaleOffer(Bill $bill, Offer $offer, ?int $freeProductId = null, int $freeQty = 0, float $benefitAmount = 0): void
    {
        if (strtoupper($bill->status) !== 'COMPLETED') {
            return;
        }

        $outletId = $bill->store_id ?: 1;

        // 1. Record Usage Snapshot
        OfferUsage::create([
            'offer_id' => $offer->id,
            'outlet_id' => $outletId,
            'bill_id' => $bill->id,
            'customer_id' => $bill->customer_id,
            'offer_name_snapshot' => $offer->name,
            'benefit_amount' => $benefitAmount,
            'free_product_id' => $freeProductId ?: $offer->free_product_id,
            'free_quantity' => $freeQty ?: $offer->free_quantity,
        ]);

        // 2. Deduct Free Product Stock if applicable
        $targetProductId = $freeProductId ?: $offer->free_product_id;
        $qtyToDeduct = $freeQty ?: ($offer->free_quantity ?: 0);

        if ($targetProductId && $qtyToDeduct > 0) {
            $batch = Batch::where('product_id', $targetProductId)
                ->where('stock_qty', '>=', $qtyToDeduct)
                ->whereDate('expiry_date', '>=', now()->startOfDay())
                ->orderBy('expiry_date', 'asc')
                ->first();

            if (!$batch) {
                // Fallback to any batch with stock
                $batch = Batch::where('product_id', $targetProductId)
                    ->where('stock_qty', '>', 0)
                    ->orderBy('expiry_date', 'asc')
                    ->first();
            }

            if ($batch) {
                $batch->stock_qty = max(0, $batch->stock_qty - $qtyToDeduct);
                $batch->save();
            }
        }
    }
}
