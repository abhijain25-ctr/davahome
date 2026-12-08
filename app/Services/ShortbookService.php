<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ShortbookHistory;
use App\Models\LocationStock;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class ShortbookService
{
    /**
     * Recalculate Shortbook status for a specific product.
     */
    public static function recalculate($productId, string $source = 'System', $userId = null): void
    {
        $product = Product::find($productId);
        if (!$product) {
            return;
        }

        $userId = $userId ?? Auth::id();
        $saleableStock = $product->saleableStock();
        $threshold = (int) ($product->shortbook_threshold ?? 10);
        if ($threshold <= 0) {
            $threshold = 10;
        }

        $activeRecord = ShortbookHistory::where('product_id', $productId)
            ->whereNull('fulfilled_at')
            ->first();

        if ($saleableStock <= $threshold) {
            // Product MUST be in Shortbook
            $status = ($saleableStock <= 0) ? 'OUT OF STOCK' : 'LOW STOCK';

            if ($activeRecord) {
                // Already in Shortbook - update status if changed
                if ($activeRecord->status !== $status) {
                    $activeRecord->status = $status;
                    $activeRecord->save();
                }
            } else {
                // Newly entering Shortbook - create new history cycle
                ShortbookHistory::create([
                    'product_id' => $productId,
                    'entered_at' => Carbon::now(),
                    'stock_at_entry' => $saleableStock,
                    'threshold' => $threshold,
                    'status' => $status,
                    'source' => $source,
                    'created_by' => $userId,
                ]);
            }
        } else {
            // Product stock replenished above threshold - REMOVE from active Shortbook
            if ($activeRecord) {
                $restockQty = max(0, $saleableStock - $activeRecord->stock_at_entry);
                $activeRecord->update([
                    'fulfilled_at' => Carbon::now(),
                    'stock_after_fulfillment' => $saleableStock,
                    'restock_quantity' => $restockQty,
                ]);
            }
        }

        // Trigger Auto Reorder Suggestion Engine for this product
        try {
            /** @var AutoReorderService $reorderService */
            $reorderService = app(AutoReorderService::class);
            $reorderService->calculateAndSyncSuggestionForProduct($product, [], $source);
        } catch (\Throwable $e) {
            // Log error silently if auto reorder engine encounters exception
        }
    }

    /**
     * Intelligent Reorder Recommendation Engine:
     * 1. Outlet Need -> Check Warehouse Surplus -> Transfer Recommendation
     * 2. If Warehouse Insufficient -> Purchase Recommendation
     */
    public static function getReorderRecommendation(int $productId, int $outletId = 1): array
    {
        $product = Product::find($productId);
        if (!$product) {
            return ['recommendation_type' => 'NONE', 'suggested_qty' => 0];
        }

        $threshold = (int) ($product->shortbook_threshold ?? $product->min_stock_level ?? 10);
        
        $outletStock = LocationStock::whereIn('batch_id', function($bq) use ($productId) {
            $bq->select('id')->from('batches')->where('product_id', $productId)->where('is_active', true);
        })->where('outlet_id', $outletId)->sum('physical_qty');

        if ($outletStock > $threshold) {
            return [
                'recommendation_type' => 'SUFFICIENT_STOCK',
                'outlet_stock' => $outletStock,
                'suggested_qty' => 0,
            ];
        }

        $warehouseOutletId = 1;
        $whStock = LocationStock::whereIn('batch_id', function($bq) use ($productId) {
            $bq->select('id')->from('batches')->where('product_id', $productId)->where('is_active', true);
        })->where('outlet_id', $warehouseOutletId)->sum('physical_qty');

        $targetStock = (int) ($product->preferred_stock_level ?? $product->max_stock_level ?? 50);
        $neededQty = max(10, $targetStock - $outletStock);

        if ($outletId !== $warehouseOutletId && $whStock > $threshold) {
            $transferrable = min($neededQty, $whStock - $threshold);
            if ($transferrable > 0) {
                return [
                    'recommendation_type' => 'STOCK_TRANSFER',
                    'source' => 'Central Warehouse',
                    'outlet_stock' => $outletStock,
                    'warehouse_stock' => $whStock,
                    'suggested_qty' => $transferrable,
                    'notes' => "Central Warehouse has {$whStock} units available. Request internal stock transfer.",
                ];
            }
        }

        return [
            'recommendation_type' => 'PURCHASE_ORDER',
            'source' => 'External Distributor',
            'outlet_stock' => $outletStock,
            'warehouse_stock' => $whStock,
            'suggested_qty' => $neededQty,
            'notes' => "Central Warehouse stock is low ({$whStock} units). Place purchase order with distributor.",
        ];
    }

    /**
     * Recalculate Shortbook for all active products in the system.
     */
    public static function recalculateAll(string $source = 'System'): void
    {
        $products = Product::where('status', 'active')->pluck('id');
        foreach ($products as $id) {
            self::recalculate($id, $source);
        }
    }
}
