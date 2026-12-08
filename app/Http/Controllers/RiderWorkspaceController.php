<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\Rider;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RiderWorkspaceController extends Controller
{
    protected DeliveryService $deliveryService;

    public function __construct(DeliveryService $deliveryService)
    {
        $this->deliveryService = $deliveryService;
    }

    /**
     * Get or resolve current authenticated user's rider profile.
     */
    protected function getRiderProfile()
    {
        $user = Auth::user();

        // 1. Direct model relation
        if ($user->riderProfile) {
            return $user->riderProfile;
        }

        // 2. Lookup by user_id
        $rider = Rider::where('user_id', $user->id)->first();
        if ($rider) {
            return $rider;
        }

        // 3. Lookup by phone or employee code matching user
        return Rider::where('phone', $user->phone)
            ->orWhere('employee_code', $user->employee_id)
            ->first();
    }

    /**
     * Display Rider Mobile-Friendly Workspace.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $rider = $this->getRiderProfile();

        if (!$rider) {
            return view('rider.index', [
                'rider' => null,
                'deliveries' => collect([]),
                'completedTodayCount' => 0,
                'pendingCount' => 0,
                'error' => 'No rider profile linked to your user account. Please contact Administrator.',
            ]);
        }

        // STRICT MULTI-OUTLET & RIDER SCOPING
        $query = DeliveryOrder::with(['bill.items', 'customer', 'deliveryAddress', 'outlet'])
            ->where('rider_id', $rider->id)
            ->where('outlet_id', $rider->outlet_id);

        if ($request->input('tab') === 'completed') {
            $deliveries = (clone $query)->whereIn('status', [DeliveryOrder::STATUS_DELIVERED, DeliveryOrder::STATUS_FAILED, DeliveryOrder::STATUS_CANCELLED])
                ->whereDate('updated_at', now()->toDateString())
                ->orderBy('updated_at', 'desc')
                ->get();
        } else {
            // Default active deliveries tab
            $deliveries = (clone $query)->whereIn('status', [
                DeliveryOrder::STATUS_ASSIGNED,
                DeliveryOrder::STATUS_OUT_FOR_DELIVERY,
                DeliveryOrder::STATUS_READY_FOR_DISPATCH,
                DeliveryOrder::STATUS_CONFIRMED,
            ])->orderBy('created_at', 'asc')->get();
        }

        $completedTodayCount = DeliveryOrder::where('rider_id', $rider->id)
            ->where('outlet_id', $rider->outlet_id)
            ->where('status', DeliveryOrder::STATUS_DELIVERED)
            ->whereDate('delivered_at', now()->toDateString())
            ->count();

        $pendingCount = DeliveryOrder::where('rider_id', $rider->id)
            ->where('outlet_id', $rider->outlet_id)
            ->whereIn('status', [DeliveryOrder::STATUS_ASSIGNED, DeliveryOrder::STATUS_OUT_FOR_DELIVERY])
            ->count();

        return view('rider.index', compact('rider', 'deliveries', 'completedTodayCount', 'pendingCount'));
    }

    /**
     * Rider marks delivery OUT_FOR_DELIVERY.
     */
    public function startDelivery(Request $request, $id)
    {
        $user = Auth::user();
        $rider = $this->getRiderProfile();

        if (!$rider) {
            return back()->with('error', 'Rider profile not found.');
        }

        $order = DeliveryOrder::where('id', $id)
            ->where('rider_id', $rider->id)
            ->where('outlet_id', $rider->outlet_id)
            ->firstOrFail();

        try {
            $this->deliveryService->updateStatus($order, DeliveryOrder::STATUS_OUT_FOR_DELIVERY, $user, 'Out for delivery by Rider ' . $rider->name);
            return back()->with('success', "Order {$order->order_number} marked OUT FOR DELIVERY.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Rider marks delivery DELIVERED (with optional COD collection).
     */
    public function markDelivered(Request $request, $id)
    {
        $request->validate([
            'payment_mode' => 'nullable|string|in:CASH,UPI,CARD,CREDIT',
            'amount_collected' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $user = Auth::user();
        $rider = $this->getRiderProfile();

        if (!$rider) {
            return back()->with('error', 'Rider profile not found.');
        }

        $order = DeliveryOrder::where('id', $id)
            ->where('rider_id', $rider->id)
            ->where('outlet_id', $rider->outlet_id)
            ->firstOrFail();

        try {
            // If payment is COD and not yet collected, record collection safely
            if ($order->payment_status === DeliveryOrder::PAYMENT_STATUS_COD && $order->cod_amount_collected == 0) {
                $amountCollected = $request->filled('amount_collected') ? (float)$request->amount_collected : (float)$order->total_amount;
                $paymentMode = $request->payment_mode ?: 'CASH';

                $this->deliveryService->recordCodCollection($order, $amountCollected, $paymentMode, $rider, $user);
            }

            $this->deliveryService->updateStatus($order, DeliveryOrder::STATUS_DELIVERED, $user, $request->notes ?: 'Delivered successfully.');
            return back()->with('success', "Order {$order->order_number} successfully DELIVERED.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Rider marks delivery FAILED with reason.
     */
    public function markFailed(Request $request, $id)
    {
        $request->validate([
            'failure_reason' => 'required|string',
            'notes' => 'nullable|string',
        ]);

        $user = Auth::user();
        $rider = $this->getRiderProfile();

        if (!$rider) {
            return back()->with('error', 'Rider profile not found.');
        }

        $order = DeliveryOrder::where('id', $id)
            ->where('rider_id', $rider->id)
            ->where('outlet_id', $rider->outlet_id)
            ->firstOrFail();

        try {
            $this->deliveryService->failDelivery($order, $request->failure_reason, $user, $request->notes);
            return back()->with('success', "Order {$order->order_number} marked FAILED.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
