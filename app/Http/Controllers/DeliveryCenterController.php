<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\DeliveryOrder;
use App\Models\Outlet;
use App\Models\Rider;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeliveryCenterController extends Controller
{
    protected DeliveryService $deliveryService;

    public function __construct(DeliveryService $deliveryService)
    {
        $this->deliveryService = $deliveryService;
    }

    /**
     * Display the Delivery Center Dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Security check: Redirect rider to Rider Workspace
        if ($user->isRider()) {
            return redirect()->route('rider.deliveries');
        }

        $query = DeliveryOrder::with(['bill', 'customer', 'deliveryAddress', 'rider', 'createdBy', 'outlet']);

        // Multi-outlet isolation enforcement
        if (!$user->isAdmin()) {
            $query->where('outlet_id', $user->outlet_id);
            $selectedOutletId = $user->outlet_id;
        } else {
            $selectedOutletId = $request->input('outlet_id');
            if ($selectedOutletId) {
                $query->where('outlet_id', $selectedOutletId);
            }
        }

        // Apply filters
        if ($request->filled('fulfillment_type')) {
            $query->where('fulfillment_type', $request->fulfillment_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('rider_id')) {
            $query->where('rider_id', $request->rider_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('bill', fn($bq) => $bq->where('bill_no', 'like', "%{$search}%"))
                    ->orWhereHas('customer', fn($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        $deliveries = $query->orderBy('created_at', 'desc')->paginate(20);

        // Metrics counters
        $metricsQuery = DeliveryOrder::query();
        if (!$user->isAdmin()) {
            $metricsQuery->where('outlet_id', $user->outlet_id);
        } elseif ($selectedOutletId) {
            $metricsQuery->where('outlet_id', $selectedOutletId);
        }

        $metrics = [
            'pending' => (clone $metricsQuery)->where('status', DeliveryOrder::STATUS_PENDING)->count(),
            'pickup_ready' => (clone $metricsQuery)->where('fulfillment_type', DeliveryOrder::FULFILLMENT_PICKUP)->where('status', DeliveryOrder::STATUS_READY_FOR_PICKUP)->count(),
            'scheduled' => (clone $metricsQuery)->where('fulfillment_type', DeliveryOrder::FULFILLMENT_SCHEDULED)->where('status', DeliveryOrder::STATUS_SCHEDULED)->count(),
            'ready' => (clone $metricsQuery)->where('status', DeliveryOrder::STATUS_READY_FOR_DISPATCH)->count(),
            'assigned' => (clone $metricsQuery)->where('status', DeliveryOrder::STATUS_ASSIGNED)->count(),
            'out_for_delivery' => (clone $metricsQuery)->where('status', DeliveryOrder::STATUS_OUT_FOR_DELIVERY)->count(),
            'delivered_today' => (clone $metricsQuery)->where('status', DeliveryOrder::STATUS_DELIVERED)->whereDate('delivered_at', now()->toDateString())->count(),
            'failed_today' => (clone $metricsQuery)->where('status', DeliveryOrder::STATUS_FAILED)->whereDate('failed_at', now()->toDateString())->count(),
            'cod_pending' => (clone $metricsQuery)->where('payment_status', DeliveryOrder::PAYMENT_STATUS_COD)->sum('total_amount'),
        ];

        // Available Riders for Assignment
        $ridersQuery = Rider::active();
        if (!$user->isAdmin()) {
            $ridersQuery->where('outlet_id', $user->outlet_id);
        } elseif ($selectedOutletId) {
            $ridersQuery->where('outlet_id', $selectedOutletId);
        }
        $riders = $ridersQuery->get();

        $outlets = $user->isAdmin() ? Outlet::where('status', 'ACTIVE')->get() : collect([]);

        return view('deliveries.index', compact('deliveries', 'metrics', 'riders', 'outlets', 'selectedOutletId'));
    }

    /**
     * Create a new delivery order from an existing bill.
     */
    public function store(Request $request)
    {
        $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'recipient_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address_line' => 'required|string',
            'city' => 'required|string|max:100',
            'pincode' => 'required|string|max:10',
            'area_locality' => 'nullable|string|max:100',
            'landmark' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $user = Auth::user();
        $bill = Bill::findOrFail($request->bill_id);

        // Security check: Pharmacist/Store Incharge can only create delivery for their outlet
        if (!$user->isAdmin() && $bill->store_id != $user->outlet_id) {
            return back()->with('error', 'Unauthorized: You cannot create a delivery for another outlet.');
        }

        try {
            $deliveryOrder = $this->deliveryService->createDeliveryOrder($bill, $request->all(), $user, $request->notes);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Delivery Order {$deliveryOrder->order_number} created successfully.",
                    'delivery' => $deliveryOrder,
                ]);
            }

            return redirect()->route('deliveries.index')->with('success', "Delivery Order {$deliveryOrder->order_number} created successfully.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Assign or reassign a rider to a delivery order.
     */
    public function assignRider(Request $request, $id)
    {
        $request->validate([
            'rider_id' => 'required|exists:riders,id',
            'reassignment_reason' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();
        $order = DeliveryOrder::findOrFail($id);

        // Multi-outlet security check
        if (!$user->isAdmin() && $order->outlet_id != $user->outlet_id) {
            return back()->with('error', 'Unauthorized: Cannot access delivery orders of another outlet.');
        }

        $rider = Rider::findOrFail($request->rider_id);

        try {
            $this->deliveryService->assignRider($order, $rider, $user, $request->reassignment_reason);
            return back()->with('success', "Delivery Order {$order->order_number} assigned to Rider {$rider->name}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update delivery status.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string',
            'notes' => 'nullable|string',
            'failure_reason' => 'nullable|string',
        ]);

        $user = Auth::user();
        $order = DeliveryOrder::findOrFail($id);

        if (!$user->isAdmin() && $order->outlet_id != $user->outlet_id) {
            return back()->with('error', 'Unauthorized action for your outlet.');
        }

        try {
            if ($request->status === DeliveryOrder::STATUS_FAILED) {
                $this->deliveryService->failDelivery($order, $request->failure_reason ?: 'Other', $user, $request->notes);
            } else {
                $this->deliveryService->updateStatus($order, $request->status, $user, $request->notes);
            }

            return back()->with('success', "Delivery Order {$order->order_number} status updated to {$request->status}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Display delivery order details.
     */
    public function show($id)
    {
        $user = Auth::user();
        $order = DeliveryOrder::with(['bill.items', 'customer', 'deliveryAddress', 'rider', 'createdBy', 'outlet', 'statusHistories.changedBy', 'assignments.rider', 'assignments.assignedBy'])->findOrFail($id);

        if (!$user->isAdmin() && $order->outlet_id != $user->outlet_id) {
            abort(403, 'Unauthorized cross-outlet access denied.');
        }

        return response()->json([
            'success' => true,
            'order' => $order,
            'address_formatted' => $order->formatted_address,
        ]);
    }

    /**
     * Create a Pickup Order from Bill.
     */
    public function storePickup(Request $request)
    {
        $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'notes' => 'nullable|string',
        ]);

        $user = Auth::user();
        $bill = Bill::findOrFail($request->bill_id);

        if (!$user->isAdmin() && $bill->store_id != $user->outlet_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized: Cross-outlet fulfillment creation denied.'], 403);
        }

        try {
            $order = $this->deliveryService->createPickupOrder($bill, $user, $request->notes);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Pickup Order {$order->order_number} created cleanly.",
                    'delivery' => $order,
                ]);
            }

            return redirect()->route('deliveries.index')->with('success', "Pickup Order {$order->order_number} created.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Create a Scheduled Delivery Order from Bill.
     */
    public function storeScheduled(Request $request)
    {
        $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'scheduled_date' => 'required|date|after_or_equal:today',
            'scheduled_time_slot' => 'nullable|string',
            'recipient_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address_line' => 'required|string',
            'city' => 'required|string|max:100',
            'pincode' => 'required|string|max:10',
            'delivery_charge' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $user = Auth::user();
        $bill = Bill::findOrFail($request->bill_id);

        if (!$user->isAdmin() && $bill->store_id != $user->outlet_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized: Cross-outlet fulfillment creation denied.'], 403);
        }

        try {
            $order = $this->deliveryService->createScheduledOrder($bill, $request->all(), $user, $request->notes);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Scheduled Delivery Order {$order->order_number} created for {$order->scheduled_date->format('Y-m-d')}.",
                    'delivery' => $order,
                ]);
            }

            return redirect()->route('deliveries.index')->with('success', "Scheduled Delivery Order {$order->order_number} created.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Mark a Pickup Order as Customer Collected.
     */
    public function markPickupCollected(Request $request, $id)
    {
        $user = Auth::user();
        $order = DeliveryOrder::findOrFail($id);

        if (!$user->isAdmin() && $order->outlet_id != $user->outlet_id) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized cross-outlet action.'], 403);
            }
            return back()->with('error', 'Unauthorized cross-outlet action.');
        }

        try {
            $updated = $this->deliveryService->markPickupCollected($order, $user, $request->notes);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Pickup Order {$updated->order_number} marked Customer Collected.",
                    'delivery' => $updated,
                ]);
            }

            return back()->with('success', "Pickup Order {$updated->order_number} marked Customer Collected.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }
}
