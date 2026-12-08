<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Customer;
use App\Models\DeliveryAddress;
use App\Models\DeliveryOrder;
use App\Models\LocationStock;
use App\Models\OnlineCartItem;
use App\Models\OnlineOrder;
use App\Models\OnlineOrderItem;
use App\Models\Outlet;
use App\Models\PrescriptionUpload;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class OnlineOrderService
{
    protected DeliveryService $deliveryService;

    public function __construct(DeliveryService $deliveryService)
    {
        $this->deliveryService = $deliveryService;
    }

    /**
     * Add item to customer online cart
     */
    public function addToCart(Customer $customer, Product $product, int $quantity = 1): OnlineCartItem
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException("Quantity must be greater than zero.");
        }

        if (!$product->is_online_visible || !in_array(strtolower($product->status), ['active', '1'])) {
            throw new InvalidArgumentException("Product {$product->name} is not available for online ordering.");
        }

        $cartItem = OnlineCartItem::where('customer_id', $customer->id)
            ->where('product_id', $product->id)
            ->first();

        if ($cartItem) {
            $cartItem->update(['quantity' => $cartItem->quantity + $quantity]);
            return $cartItem->fresh();
        }

        return OnlineCartItem::create([
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
        ]);
    }

    /**
     * Get customer active cart items with calculated prices
     */
    public function getCartSummary(Customer $customer): array
    {
        $items = OnlineCartItem::with('product.batches')->where('customer_id', $customer->id)->get();

        $subtotal = 0.00;
        $totalTax = 0.00;
        $hasRxItem = false;
        $cartDetails = [];

        foreach ($items as $item) {
            $prod = $item->product;
            if (!$prod || !$prod->is_online_visible) continue;

            if ($prod->is_prescription_required) {
                $hasRxItem = true;
            }

            // Find best active batch price
            $activeBatch = $prod->batches()
                ->where('stock_qty', '>', 0)
                ->whereDate('expiry_date', '>=', now()->startOfDay())
                ->orderBy('expiry_date', 'asc')
                ->first();

            $mrp = $activeBatch ? floatval($activeBatch->mrp) : 0.00;
            $unitPrice = $prod->online_selling_price ?: ($activeBatch ? floatval($activeBatch->selling_price) : $mrp);
            $gstRate = floatval($prod->gst_rate ?? 12.00);

            $itemSubtotal = round($unitPrice * $item->quantity, 2);
            $itemTax = round(($itemSubtotal * $gstRate) / 100, 2);

            $subtotal += $itemSubtotal;
            $totalTax += $itemTax;

            $cartDetails[] = [
                'id' => $item->id,
                'product_id' => $prod->id,
                'name' => $prod->name,
                'composition' => $prod->composition,
                'quantity' => $item->quantity,
                'mrp' => $mrp,
                'unit_price' => $unitPrice,
                'gst_rate' => $gstRate,
                'total_price' => $itemSubtotal,
                'is_rx_required' => (bool) $prod->is_prescription_required,
                'batch_id' => $activeBatch?->id,
            ];
        }

        $deliveryCharge = $subtotal > 500 ? 0.00 : 30.00;
        $grandTotal = round($subtotal + $totalTax + $deliveryCharge, 2);

        return [
            'items' => $cartDetails,
            'item_count' => count($cartDetails),
            'subtotal' => round($subtotal, 2),
            'tax_amount' => round($totalTax, 2),
            'delivery_charge' => round($deliveryCharge, 2),
            'discount_amount' => 0.00,
            'total_amount' => $grandTotal,
            'has_rx_item' => $hasRxItem,
        ];
    }

    /**
     * Resolve best fulfillment outlet based on customer address pincode or selection
     */
    public function resolveOutlet(?int $outletId, ?string $pincode = null): Outlet
    {
        if ($outletId) {
            $outlet = Outlet::find($outletId);
            if ($outlet && $outlet->status === 'Active') {
                return $outlet;
            }
        }

        // Default to Central Warehouse or first active retail outlet
        $outlet = Outlet::where('status', 'Active')->where('store_type', 'Company-Owned')->first();
        if (!$outlet) {
            $outlet = Outlet::where('status', 'Active')->first();
        }

        if (!$outlet) {
            throw new RuntimeException("No active fulfillment outlets available.");
        }

        return $outlet;
    }

    /**
     * Create an Online Order from customer cart with soft stock reservation
     */
    public function createOnlineOrder(Customer $customer, array $data): OnlineOrder
    {
        $cart = $this::getCartSummary($customer);
        if (empty($cart['items'])) {
            throw new InvalidArgumentException("Cannot place an order with an empty cart.");
        }

        $outlet = $this->resolveOutlet($data['outlet_id'] ?? null, $data['pincode'] ?? null);
        $fulfillmentType = strtoupper($data['fulfillment_type'] ?? 'HOME_DELIVERY');

        // Address Snapshot
        $addressSnapshot = [
            'recipient_name' => $data['recipient_name'] ?? $customer->name,
            'phone' => $data['phone'] ?? $customer->phone,
            'address_line' => $data['address_line'] ?? $customer->address ?? 'Standard Delivery Address',
            'city' => $data['city'] ?? 'Udaipur',
            'state' => $data['state'] ?? 'Rajasthan',
            'pincode' => $data['pincode'] ?? '313001',
            'landmark' => $data['landmark'] ?? null,
        ];

        return DB::transaction(function () use ($customer, $outlet, $fulfillmentType, $cart, $addressSnapshot, $data) {
            // Determine initial status: PHARMACIST_REVIEW if Rx items present
            $initialStatus = $cart['has_rx_item']
                ? OnlineOrder::STATUS_PHARMACIST_REVIEW
                : OnlineOrder::STATUS_ORDER_PLACED;

            $datePrefix = date('Ymd');
            $countToday = OnlineOrder::whereDate('created_at', now()->toDateString())->count() + 1;
            $orderNumber = 'WEB-' . $datePrefix . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);

            $order = OnlineOrder::create([
                'order_number' => $orderNumber,
                'customer_id' => $customer->id,
                'outlet_id' => $outlet->id,
                'fulfillment_type' => $fulfillmentType,
                'status' => $initialStatus,
                'payment_status' => OnlineOrder::PAYMENT_STATUS_PENDING,
                'payment_mode' => strtoupper($data['payment_mode'] ?? 'COD'),
                'subtotal' => $cart['subtotal'],
                'delivery_charge' => floatval($data['delivery_charge'] ?? $cart['delivery_charge']),
                'discount_amount' => $cart['discount_amount'],
                'tax_amount' => $cart['tax_amount'],
                'total_amount' => $cart['subtotal'] + floatval($data['delivery_charge'] ?? $cart['delivery_charge']) + $cart['tax_amount'],
                'scheduled_date' => $data['scheduled_date'] ?? null,
                'scheduled_time_slot' => $data['scheduled_time_slot'] ?? null,
                'delivery_address_snapshot' => $addressSnapshot,
                'notes' => $data['notes'] ?? null,
            ]);

            // Create Order Items and Soft Reserve Stock
            foreach ($cart['items'] as $item) {
                OnlineOrderItem::create([
                    'online_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'batch_id' => $item['batch_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'mrp' => $item['mrp'],
                    'unit_price' => $item['unit_price'],
                    'tax_percent' => $item['gst_rate'],
                    'total_price' => $item['total_price'],
                ]);

                // Soft Stock Reservation on LocationStock
                if (!empty($item['batch_id'])) {
                    $locStock = LocationStock::getOrCreateForBatch($item['batch_id'], $outlet->id);
                    $locStock->increment('reserved_qty', $item['quantity']);
                }
            }

            // Handle Prescription Attachment if uploaded
            if (!empty($data['prescription_path'])) {
                PrescriptionUpload::create([
                    'online_order_id' => $order->id,
                    'customer_id' => $customer->id,
                    'file_path' => $data['prescription_path'],
                    'verification_status' => 'PENDING',
                ]);
            }

            // Clear Cart after successful order creation
            OnlineCartItem::where('customer_id', $customer->id)->delete();

            ActivityLog::create([
                'user_id' => null,
                'user_name' => $customer->name,
                'user_role' => 'customer',
                'outlet_id' => $outlet->id,
                'module' => 'Online Ordering',
                'action' => 'CREATE_ONLINE_ORDER',
                'description' => "Placed Online Order {$order->order_number} (Fulfillment: {$fulfillmentType}, Status: {$initialStatus})",
            ]);

            return $order;
        });
    }

    /**
     * Pharmacist approves Online Order and generates authoritative POS Bill & DeliveryOrder
     */
    public function approveAndCreatePOSBill(OnlineOrder $order, User $pharmacist, ?string $notes = null): Bill
    {
        if (in_array($order->status, [OnlineOrder::STATUS_CANCELLED, OnlineOrder::STATUS_REJECTED])) {
            throw new RuntimeException("Cannot approve a cancelled or rejected online order.");
        }

        if ($order->bill_id) {
            return Bill::findOrFail($order->bill_id);
        }

        return DB::transaction(function () use ($order, $pharmacist, $notes) {
            $customer = $order->customer;

            // Generate POS Bill using standard Billing format
            $billNo = 'INV-WEB-' . date('Ymd') . '-' . rand(1000, 9999);

            $bill = Bill::create([
                'bill_no' => $billNo,
                'store_id' => $order->outlet_id,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'bill_date' => now()->toDateString(),
                'total_amount' => $order->subtotal,
                'discount_amount' => $order->discount_amount,
                'tax_amount' => $order->tax_amount,
                'net_amount' => $order->total_amount,
                'paid_amount' => strtolower($order->payment_mode) === 'cod' ? 0.00 : $order->total_amount,
                'payment_mode' => $order->payment_mode,
                'status' => 'Completed',
                'created_by' => $pharmacist->id,
            ]);

            // Convert Online Order Items to POS Bill Items & perform physical stock deduction
            foreach ($order->items as $item) {
                $batch = $item->batch_id ? Batch::find($item->batch_id) : null;
                $batchNo = $item->batch?->batch_no ?: ($batch?->batch_no ?: 'N/A');
                $expiryDate = $item->batch?->expiry_date ?: ($batch?->expiry_date ?: now()->addYear()->toDateString());

                BillItem::create([
                    'bill_id' => $bill->id,
                    'product_id' => $item->product_id,
                    'batch_id' => $item->batch_id,
                    'batch_no' => $batchNo,
                    'expiry_date' => $expiryDate,
                    'quantity' => $item->quantity,
                    'mrp' => $item->mrp,
                    'unit_price' => $item->unit_price,
                    'discount_amount' => 0.00,
                    'gst_rate' => $item->tax_percent,
                    'gst_amount' => round(($item->total_price * $item->tax_percent) / 100, 2),
                    'total_amount' => $item->total_price,
                ]);

                // Decrement Physical Batch Stock & Release Soft Reservation
                if ($item->batch_id) {
                    $batch = Batch::find($item->batch_id);
                    if ($batch) {
                        $batch->decrement('stock_qty', $item->quantity);
                    }

                    $locStock = LocationStock::getOrCreateForBatch($item->batch_id, $order->outlet_id);
                    if ($locStock) {
                        $locStock->decrement('physical_qty', min($locStock->physical_qty, $item->quantity));
                        $locStock->decrement('reserved_qty', min($locStock->reserved_qty, $item->quantity));
                    }
                }
            }

            // Update Prescription Upload status if attached
            PrescriptionUpload::where('online_order_id', $order->id)->update([
                'verification_status' => 'APPROVED',
                'verified_by_user_id' => $pharmacist->id,
                'pharmacist_notes' => $notes ?: 'Approved by pharmacist',
            ]);

            // Update Online Order status
            $order->update([
                'bill_id' => $bill->id,
                'status' => OnlineOrder::STATUS_ORDER_CONFIRMED,
                'confirmed_by_user_id' => $pharmacist->id,
                'confirmed_at' => now(),
            ]);

            // Spawn DeliveryOrder based on fulfillment choice
            $addressSnap = $order->delivery_address_snapshot ?? [];
            if ($order->fulfillment_type === 'PICKUP') {
                $this->deliveryService->createPickupOrder($bill, $pharmacist, "Online Pickup Order {$order->order_number}");
            } elseif ($order->fulfillment_type === 'SCHEDULED') {
                $this->deliveryService->createScheduledOrder($bill, array_merge($addressSnap, [
                    'scheduled_date' => $order->scheduled_date?->toDateString() ?: now()->toDateString(),
                    'scheduled_time_slot' => $order->scheduled_time_slot,
                    'delivery_charge' => $order->delivery_charge,
                ]), $pharmacist, "Online Scheduled Delivery Order {$order->order_number}");
            } else {
                $this->deliveryService->createDeliveryOrder($bill, array_merge($addressSnap, [
                    'delivery_charge' => $order->delivery_charge,
                ]), $pharmacist, "Online Home Delivery Order {$order->order_number}");
            }

            ActivityLog::create([
                'user_id' => $pharmacist->id,
                'user_name' => $pharmacist->name,
                'user_role' => $pharmacist->role,
                'outlet_id' => $order->outlet_id,
                'module' => 'Online Ordering',
                'action' => 'CONFIRM_ONLINE_ORDER',
                'description' => "Confirmed Online Order {$order->order_number} and generated POS Bill #{$bill->bill_no}",
            ]);

            return $bill;
        });
    }

    /**
     * Cancel Online Order and release reserved stock
     */
    public function cancelOrder(OnlineOrder $order, string $reason, User $user): OnlineOrder
    {
        if ($order->status === OnlineOrder::STATUS_CANCELLED) {
            return $order;
        }

        return DB::transaction(function () use ($order, $reason, $user) {
            // Release Soft Reserved Stock
            foreach ($order->items as $item) {
                if ($item->batch_id) {
                    $locStock = LocationStock::where('batch_id', $item->batch_id)
                        ->where('outlet_id', $order->outlet_id)
                        ->first();

                    if ($locStock && $locStock->reserved_qty > 0) {
                        $locStock->decrement('reserved_qty', min($locStock->reserved_qty, $item->quantity));
                    }
                }
            }

            $order->update([
                'status' => OnlineOrder::STATUS_CANCELLED,
                'rejection_reason' => $reason,
                'cancelled_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $user->role,
                'outlet_id' => $order->outlet_id,
                'module' => 'Online Ordering',
                'action' => 'CANCEL_ONLINE_ORDER',
                'description' => "Cancelled Online Order {$order->order_number}. Reason: {$reason}",
            ]);

            return $order->fresh();
        });
    }
}
