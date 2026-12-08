<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\DeliveryAddress;
use App\Models\DeliveryOrder;
use App\Models\DeliveryStatusHistory;
use App\Models\Rider;
use App\Models\RiderAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class DeliveryService
{
    /**
     * Create a new Delivery Order from an existing completed Bill.
     */
    public function createDeliveryOrder(Bill $bill, array $addressData, User $creator, ?string $notes = null): DeliveryOrder
    {
        // Check for existing active delivery order for this bill
        $existing = DeliveryOrder::where('bill_id', $bill->id)
            ->whereNotIn('status', [DeliveryOrder::STATUS_CANCELLED, DeliveryOrder::STATUS_FAILED])
            ->first();

        if ($existing) {
            throw new RuntimeException("An active delivery order ({$existing->order_number}) already exists for Bill #{$bill->bill_no}.");
        }

        return DB::transaction(function () use ($bill, $addressData, $creator, $notes) {
            // Find or create customer delivery address
            $address = null;
            if (!empty($addressData['address_id'])) {
                $address = DeliveryAddress::find($addressData['address_id']);
            }

            if (!$address) {
                $address = DeliveryAddress::create([
                    'customer_id' => $bill->customer_id,
                    'recipient_name' => $addressData['recipient_name'] ?? $bill->customer_name ?? 'Customer',
                    'phone' => $addressData['phone'] ?? $bill->customer_phone ?? '0000000000',
                    'address_line' => $addressData['address_line'] ?? 'Standard Delivery Address',
                    'area_locality' => $addressData['area_locality'] ?? null,
                    'city' => $addressData['city'] ?? 'City',
                    'state' => $addressData['state'] ?? 'State',
                    'pincode' => $addressData['pincode'] ?? '000000',
                    'landmark' => $addressData['landmark'] ?? null,
                    'label' => $addressData['label'] ?? 'Home',
                    'is_default' => $addressData['is_default'] ?? false,
                ]);
            }

            // Snapshot address details to prevent historical alteration
            $addressSnapshot = [
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'address_line' => $address->address_line,
                'area_locality' => $address->area_locality,
                'city' => $address->city,
                'state' => $address->state,
                'pincode' => $address->pincode,
                'landmark' => $address->landmark,
                'label' => $address->label,
            ];

            // Generate Unique Order Number
            $datePrefix = date('Ymd');
            $countToday = DeliveryOrder::whereDate('created_at', now()->toDateString())->count() + 1;
            $orderNumber = 'DEL-' . $datePrefix . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);

            // Determine initial payment status
            $paymentStatus = DeliveryOrder::PAYMENT_STATUS_PENDING;
            if (strtolower($bill->payment_mode) === 'credit') {
                $paymentStatus = DeliveryOrder::PAYMENT_STATUS_CREDIT;
            } elseif ($bill->paid_amount >= $bill->net_amount || strtolower($bill->status) === 'paid') {
                $paymentStatus = DeliveryOrder::PAYMENT_STATUS_PAID;
            } else {
                $paymentStatus = DeliveryOrder::PAYMENT_STATUS_COD;
            }

            $order = DeliveryOrder::create([
                'order_number' => $orderNumber,
                'outlet_id' => $bill->store_id,
                'bill_id' => $bill->id,
                'customer_id' => $bill->customer_id,
                'fulfillment_type' => DeliveryOrder::FULFILLMENT_HOME_DELIVERY,
                'delivery_address_id' => $address->id,
                'delivery_address_snapshot' => $addressSnapshot,
                'rider_id' => null,
                'status' => DeliveryOrder::STATUS_PENDING,
                'payment_status' => $paymentStatus,
                'payment_mode' => $bill->payment_mode,
                'total_amount' => $bill->net_amount,
                'delivery_charge' => floatval($addressData['delivery_charge'] ?? 0.00),
                'cod_amount_collected' => 0.00,
                'notes' => $notes,
                'created_by_user_id' => $creator->id,
            ]);

            // Status History Log
            DeliveryStatusHistory::create([
                'delivery_order_id' => $order->id,
                'from_status' => null,
                'to_status' => DeliveryOrder::STATUS_PENDING,
                'changed_by_user_id' => $creator->id,
                'notes' => 'Home Delivery Order created from Bill #' . $bill->bill_no,
            ]);

            // Activity Log
            ActivityLog::create([
                'user_id' => $creator->id,
                'user_name' => $creator->name,
                'user_role' => $creator->role,
                'outlet_id' => $bill->store_id,
                'module' => 'Home Delivery',
                'action' => 'CREATE_DELIVERY_ORDER',
                'description' => "Created Home Delivery Order {$order->order_number} for Bill #{$bill->bill_no}",
            ]);

            return $order;
        });
    }

    /**
     * Create a Pickup order for customer store collection.
     */
    public function createPickupOrder(Bill $bill, User $creator, ?string $notes = null): DeliveryOrder
    {
        $existing = DeliveryOrder::where('bill_id', $bill->id)
            ->whereNotIn('status', [DeliveryOrder::STATUS_CANCELLED, DeliveryOrder::STATUS_FAILED])
            ->first();

        if ($existing) {
            throw new RuntimeException("An active delivery/fulfillment order ({$existing->order_number}) already exists for Bill #{$bill->bill_no}.");
        }

        return DB::transaction(function () use ($bill, $creator, $notes) {
            $addressSnapshot = [
                'recipient_name' => $bill->customer_name ?? 'Walk-in Customer',
                'phone' => $bill->customer_phone ?? 'N/A',
                'address_line' => 'Store Pickup at Outlet #' . $bill->store_id,
                'city' => 'In-Store',
                'state' => 'N/A',
                'pincode' => '000000',
            ];

            $datePrefix = date('Ymd');
            $countToday = DeliveryOrder::whereDate('created_at', now()->toDateString())->count() + 1;
            $orderNumber = 'PKP-' . $datePrefix . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);

            $paymentStatus = DeliveryOrder::PAYMENT_STATUS_PENDING;
            if (strtolower($bill->payment_mode) === 'credit') {
                $paymentStatus = DeliveryOrder::PAYMENT_STATUS_CREDIT;
            } elseif ($bill->paid_amount >= $bill->net_amount || strtolower($bill->status) === 'paid') {
                $paymentStatus = DeliveryOrder::PAYMENT_STATUS_PAID;
            } else {
                $paymentStatus = DeliveryOrder::PAYMENT_STATUS_COD;
            }

            $order = DeliveryOrder::create([
                'order_number' => $orderNumber,
                'outlet_id' => $bill->store_id,
                'bill_id' => $bill->id,
                'customer_id' => $bill->customer_id,
                'fulfillment_type' => DeliveryOrder::FULFILLMENT_PICKUP,
                'delivery_address_id' => null,
                'delivery_address_snapshot' => $addressSnapshot,
                'rider_id' => null,
                'status' => DeliveryOrder::STATUS_READY_FOR_PICKUP,
                'payment_status' => $paymentStatus,
                'payment_mode' => $bill->payment_mode,
                'total_amount' => $bill->net_amount,
                'delivery_charge' => 0.00,
                'cod_amount_collected' => 0.00,
                'notes' => $notes,
                'created_by_user_id' => $creator->id,
            ]);

            DeliveryStatusHistory::create([
                'delivery_order_id' => $order->id,
                'from_status' => null,
                'to_status' => DeliveryOrder::STATUS_READY_FOR_PICKUP,
                'changed_by_user_id' => $creator->id,
                'notes' => 'Pickup Order created from Bill #' . $bill->bill_no,
            ]);

            ActivityLog::create([
                'user_id' => $creator->id,
                'user_name' => $creator->name,
                'user_role' => $creator->role,
                'outlet_id' => $bill->store_id,
                'module' => 'Home Delivery',
                'action' => 'CREATE_PICKUP_ORDER',
                'description' => "Created Pickup Order {$order->order_number} for Bill #{$bill->bill_no}",
            ]);

            return $order;
        });
    }

    /**
     * Mark a Pickup order as Customer Collected (Delivered/Completed).
     */
    public function markPickupCollected(DeliveryOrder $order, User $user, ?string $notes = null): DeliveryOrder
    {
        if ($order->fulfillment_type !== DeliveryOrder::FULFILLMENT_PICKUP) {
            throw new InvalidArgumentException("Fulfillment order {$order->order_number} is not a Pickup order.");
        }

        if ($order->status === DeliveryOrder::STATUS_DELIVERED) {
            return $order;
        }

        return DB::transaction(function () use ($order, $user, $notes) {
            $fromStatus = $order->status;

            $order->update([
                'status' => DeliveryOrder::STATUS_DELIVERED,
                'delivered_at' => now(),
                'pickup_completed_at' => now(),
                'notes' => $notes ?: $order->notes,
            ]);

            DeliveryStatusHistory::create([
                'delivery_order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => DeliveryOrder::STATUS_DELIVERED,
                'changed_by_user_id' => $user->id,
                'notes' => 'Customer collected order from store. ' . ($notes ?: ''),
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $user->role,
                'outlet_id' => $order->outlet_id,
                'module' => 'Home Delivery',
                'action' => 'PICKUP_COLLECTED',
                'description' => "Pickup Order {$order->order_number} collected by customer",
            ]);

            return $order->fresh();
        });
    }

    /**
     * Create a Scheduled Delivery order for a future date/time.
     */
    public function createScheduledOrder(Bill $bill, array $data, User $creator, ?string $notes = null): DeliveryOrder
    {
        $existing = DeliveryOrder::where('bill_id', $bill->id)
            ->whereNotIn('status', [DeliveryOrder::STATUS_CANCELLED, DeliveryOrder::STATUS_FAILED])
            ->first();

        if ($existing) {
            throw new RuntimeException("An active delivery order ({$existing->order_number}) already exists for Bill #{$bill->bill_no}.");
        }

        $scheduledDate = $data['scheduled_date'] ?? null;
        if (!$scheduledDate || strtotime($scheduledDate) < strtotime(date('Y-m-d'))) {
            throw new InvalidArgumentException("Scheduled date cannot be in the past.");
        }

        return DB::transaction(function () use ($bill, $data, $scheduledDate, $creator, $notes) {
            $address = null;
            if (!empty($data['address_id'])) {
                $address = DeliveryAddress::find($data['address_id']);
            }

            if (!$address) {
                $address = DeliveryAddress::create([
                    'customer_id' => $bill->customer_id,
                    'recipient_name' => $data['recipient_name'] ?? $bill->customer_name ?? 'Customer',
                    'phone' => $data['phone'] ?? $bill->customer_phone ?? '0000000000',
                    'address_line' => $data['address_line'] ?? 'Standard Delivery Address',
                    'area_locality' => $data['area_locality'] ?? null,
                    'city' => $data['city'] ?? 'City',
                    'state' => $data['state'] ?? 'State',
                    'pincode' => $data['pincode'] ?? '000000',
                    'landmark' => $data['landmark'] ?? null,
                    'label' => $data['label'] ?? 'Home',
                    'is_default' => $data['is_default'] ?? false,
                ]);
            }

            $addressSnapshot = [
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'address_line' => $address->address_line,
                'area_locality' => $address->area_locality,
                'city' => $address->city,
                'state' => $address->state,
                'pincode' => $address->pincode,
                'landmark' => $address->landmark,
                'label' => $address->label,
            ];

            $datePrefix = date('Ymd');
            $countToday = DeliveryOrder::whereDate('created_at', now()->toDateString())->count() + 1;
            $orderNumber = 'SCH-' . $datePrefix . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);

            $paymentStatus = DeliveryOrder::PAYMENT_STATUS_PENDING;
            if (strtolower($bill->payment_mode) === 'credit') {
                $paymentStatus = DeliveryOrder::PAYMENT_STATUS_CREDIT;
            } elseif ($bill->paid_amount >= $bill->net_amount || strtolower($bill->status) === 'paid') {
                $paymentStatus = DeliveryOrder::PAYMENT_STATUS_PAID;
            } else {
                $paymentStatus = DeliveryOrder::PAYMENT_STATUS_COD;
            }

            $order = DeliveryOrder::create([
                'order_number' => $orderNumber,
                'outlet_id' => $bill->store_id,
                'bill_id' => $bill->id,
                'customer_id' => $bill->customer_id,
                'fulfillment_type' => DeliveryOrder::FULFILLMENT_SCHEDULED,
                'scheduled_date' => $scheduledDate,
                'scheduled_time_slot' => $data['scheduled_time_slot'] ?? null,
                'delivery_address_id' => $address->id,
                'delivery_address_snapshot' => $addressSnapshot,
                'rider_id' => null,
                'status' => DeliveryOrder::STATUS_SCHEDULED,
                'payment_status' => $paymentStatus,
                'payment_mode' => $bill->payment_mode,
                'total_amount' => $bill->net_amount,
                'delivery_charge' => floatval($data['delivery_charge'] ?? 0.00),
                'cod_amount_collected' => 0.00,
                'notes' => $notes,
                'created_by_user_id' => $creator->id,
            ]);

            DeliveryStatusHistory::create([
                'delivery_order_id' => $order->id,
                'from_status' => null,
                'to_status' => DeliveryOrder::STATUS_SCHEDULED,
                'changed_by_user_id' => $creator->id,
                'notes' => "Scheduled Delivery Order created for {$scheduledDate} (" . ($data['scheduled_time_slot'] ?? 'Anytime') . ")",
            ]);

            ActivityLog::create([
                'user_id' => $creator->id,
                'user_name' => $creator->name,
                'user_role' => $creator->role,
                'outlet_id' => $bill->store_id,
                'module' => 'Home Delivery',
                'action' => 'CREATE_SCHEDULED_DELIVERY',
                'description' => "Created Scheduled Delivery Order {$order->order_number} for Bill #{$bill->bill_no} on {$scheduledDate}",
            ]);

            return $order;
        });
    }

    /**
     * Assign or reassign a rider to a delivery order.
     */
    public function assignRider(DeliveryOrder $order, Rider $rider, User $assignedBy, ?string $reassignmentReason = null): DeliveryOrder
    {
        // Security check: Rider must belong to the same outlet
        if ($rider->outlet_id !== $order->outlet_id) {
            throw new InvalidArgumentException("Rider {$rider->name} belongs to Outlet #{$rider->outlet_id}, but Delivery Order belongs to Outlet #{$order->outlet_id}.");
        }

        if ($rider->status !== 'ACTIVE') {
            throw new InvalidArgumentException("Rider {$rider->name} is INACTIVE and cannot be assigned.");
        }

        return DB::transaction(function () use ($order, $rider, $assignedBy, $reassignmentReason) {
            $previousRiderId = $order->rider_id;

            // Deactivate existing active assignment
            RiderAssignment::where('delivery_order_id', $order->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            // Create new assignment log
            RiderAssignment::create([
                'delivery_order_id' => $order->id,
                'rider_id' => $rider->id,
                'assigned_by_user_id' => $assignedBy->id,
                'assigned_at' => now(),
                'previous_rider_id' => $previousRiderId,
                'reassignment_reason' => $reassignmentReason,
                'is_active' => true,
            ]);

            $fromStatus = $order->status;
            $newStatus = in_array($order->status, [DeliveryOrder::STATUS_PENDING, DeliveryOrder::STATUS_CONFIRMED, DeliveryOrder::STATUS_READY_FOR_DISPATCH])
                ? DeliveryOrder::STATUS_ASSIGNED
                : $order->status;

            $order->update([
                'rider_id' => $rider->id,
                'assigned_at' => now(),
                'status' => $newStatus,
            ]);

            if ($fromStatus !== $newStatus) {
                DeliveryStatusHistory::create([
                    'delivery_order_id' => $order->id,
                    'from_status' => $fromStatus,
                    'to_status' => $newStatus,
                    'changed_by_user_id' => $assignedBy->id,
                    'notes' => $previousRiderId ? "Reassigned to Rider {$rider->name}. Reason: {$reassignmentReason}" : "Assigned to Rider {$rider->name}",
                ]);
            }

            ActivityLog::create([
                'user_id' => $assignedBy->id,
                'user_name' => $assignedBy->name,
                'user_role' => $assignedBy->role,
                'outlet_id' => $order->outlet_id,
                'module' => 'Home Delivery',
                'action' => $previousRiderId ? 'REASSIGN_RIDER' : 'ASSIGN_RIDER',
                'description' => "Delivery Order {$order->order_number} assigned to Rider {$rider->name}",
            ]);

            return $order->fresh();
        });
    }

    /**
     * Update delivery status with strict state machine validation.
     */
    public function updateStatus(DeliveryOrder $order, string $toStatus, User $user, ?string $notes = null): DeliveryOrder
    {
        $fromStatus = $order->status;

        if ($fromStatus === $toStatus) {
            return $order;
        }

        // Validate allowed transitions
        $this->validateStateTransition($fromStatus, $toStatus, $user);

        return DB::transaction(function () use ($order, $fromStatus, $toStatus, $user, $notes) {
            $updates = [
                'status' => $toStatus,
                'notes' => $notes ?: $order->notes,
            ];

            if ($toStatus === DeliveryOrder::STATUS_OUT_FOR_DELIVERY) {
                $updates['dispatched_at'] = now();
            } elseif ($toStatus === DeliveryOrder::STATUS_DELIVERED) {
                $updates['delivered_at'] = now();
            } elseif ($toStatus === DeliveryOrder::STATUS_FAILED) {
                $updates['failed_at'] = now();
                $updates['failure_reason'] = $notes ?: 'Delivery Failed';
            }

            $order->update($updates);

            DeliveryStatusHistory::create([
                'delivery_order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'changed_by_user_id' => $user->id,
                'notes' => $notes,
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $user->role,
                'outlet_id' => $order->outlet_id,
                'module' => 'Home Delivery',
                'action' => 'UPDATE_DELIVERY_STATUS',
                'description' => "Delivery Order {$order->order_number} status changed from {$fromStatus} to {$toStatus}",
            ]);

            return $order->fresh();
        });
    }

    /**
     * Record Cash On Delivery (COD) collection safely with idempotency.
     */
    public function recordCodCollection(DeliveryOrder $order, float $amountCollected, string $paymentMode, Rider $rider, User $user): DeliveryOrder
    {
        // Idempotency check: Cannot collect COD twice
        if ($order->cod_amount_collected > 0 || $order->payment_status === DeliveryOrder::PAYMENT_STATUS_PAID) {
            throw new RuntimeException("COD payment has already been collected for Delivery Order {$order->order_number}. Duplicate collection is blocked.");
        }

        if ($amountCollected <= 0) {
            throw new InvalidArgumentException("Collected COD amount must be greater than zero.");
        }

        return DB::transaction(function () use ($order, $amountCollected, $paymentMode, $rider, $user) {
            $order->update([
                'cod_amount_collected' => $amountCollected,
                'cod_collected_at' => now(),
                'cod_collected_by_rider_id' => $rider->id,
                'payment_status' => DeliveryOrder::PAYMENT_STATUS_PAID,
                'payment_mode' => strtoupper($paymentMode ?: 'CASH'),
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $user->role,
                'outlet_id' => $order->outlet_id,
                'module' => 'Home Delivery',
                'action' => 'COLLECT_DELIVERY_COD',
                'description' => "Collected COD ₹{$amountCollected} via {$paymentMode} for Delivery Order {$order->order_number} by Rider {$rider->name}",
            ]);

            return $order->fresh();
        });
    }

    /**
     * Mark a delivery order as failed with standardized reason.
     */
    public function failDelivery(DeliveryOrder $order, string $failureReason, User $user, ?string $notes = null): DeliveryOrder
    {
        $allowedReasons = [
            'Customer unavailable',
            'Wrong address',
            'Customer cancelled',
            'Phone unreachable',
            'Payment issue',
            'Rider issue',
            'Other'
        ];

        $reason = in_array($failureReason, $allowedReasons) ? $failureReason : 'Other: ' . $failureReason;

        return DB::transaction(function () use ($order, $reason, $user, $notes) {
            $fromStatus = $order->status;

            $order->update([
                'status' => DeliveryOrder::STATUS_FAILED,
                'failure_reason' => $reason,
                'failed_at' => now(),
                'notes' => $notes ?: $order->notes,
            ]);

            DeliveryStatusHistory::create([
                'delivery_order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => DeliveryOrder::STATUS_FAILED,
                'changed_by_user_id' => $user->id,
                'notes' => "Reason: {$reason}. " . ($notes ?: ''),
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $user->role,
                'outlet_id' => $order->outlet_id,
                'module' => 'Home Delivery',
                'action' => 'FAIL_DELIVERY',
                'description' => "Delivery Order {$order->order_number} marked FAILED. Reason: {$reason}",
            ]);

            return $order->fresh();
        });
    }

    /**
     * Validate state machine transitions.
     */
    protected function validateStateTransition(string $from, string $to, User $user): void
    {
        // Terminal states cannot transition back arbitrarily
        if ($from === DeliveryOrder::STATUS_DELIVERED && $to === DeliveryOrder::STATUS_OUT_FOR_DELIVERY) {
            throw new InvalidArgumentException("Invalid transition: Cannot move DELIVERED order back to OUT_FOR_DELIVERY.");
        }

        if ($from === DeliveryOrder::STATUS_CANCELLED && $to === DeliveryOrder::STATUS_ASSIGNED) {
            throw new InvalidArgumentException("Invalid transition: Cannot assign a CANCELLED delivery order.");
        }

        if ($from === DeliveryOrder::STATUS_DELIVERED && $to === DeliveryOrder::STATUS_CANCELLED) {
            throw new InvalidArgumentException("Invalid transition: Cannot cancel a DELIVERED order.");
        }

        if ($from === DeliveryOrder::STATUS_FAILED && $to === DeliveryOrder::STATUS_DELIVERED) {
            throw new InvalidArgumentException("Invalid transition: Failed order must be retried or reopened before marking delivered.");
        }
    }
}
