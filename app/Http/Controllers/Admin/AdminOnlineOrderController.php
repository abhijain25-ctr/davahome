<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OnlineOrder;
use App\Models\Outlet;
use App\Services\OnlineOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminOnlineOrderController extends Controller
{
    protected OnlineOrderService $onlineOrderService;

    public function __construct(OnlineOrderService $onlineOrderService)
    {
        $this->onlineOrderService = $onlineOrderService;
    }

    /**
     * Display Admin/Pharmacist Online Order Center
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = OnlineOrder::with(['customer', 'outlet', 'bill', 'items.product', 'prescriptionUploads']);

        // Multi-outlet security isolation
        if (!$user->isAdmin()) {
            $query->where('outlet_id', $user->outlet_id);
            $selectedOutletId = $user->outlet_id;
        } else {
            $selectedOutletId = $request->input('outlet_id');
            if ($selectedOutletId) {
                $query->where('outlet_id', $selectedOutletId);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('fulfillment_type')) {
            $query->where('fulfillment_type', $request->fulfillment_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(20);

        // Dashboard Counters
        $metricsQuery = OnlineOrder::query();
        if (!$user->isAdmin()) {
            $metricsQuery->where('outlet_id', $user->outlet_id);
        } elseif ($selectedOutletId) {
            $metricsQuery->where('outlet_id', $selectedOutletId);
        }

        $metrics = [
            'review_required' => (clone $metricsQuery)->where('status', OnlineOrder::STATUS_PHARMACIST_REVIEW)->count(),
            'pending_dispatch' => (clone $metricsQuery)->whereIn('status', [OnlineOrder::STATUS_ORDER_PLACED, OnlineOrder::STATUS_ORDER_CONFIRMED])->count(),
            'pickup_ready' => (clone $metricsQuery)->where('fulfillment_type', 'PICKUP')->where('status', OnlineOrder::STATUS_READY_FOR_PICKUP)->count(),
            'completed_today' => (clone $metricsQuery)->where('status', OnlineOrder::STATUS_DELIVERED)->whereDate('updated_at', now()->toDateString())->count(),
        ];

        $outlets = $user->isAdmin() ? Outlet::where('status', 'Active')->get() : collect([]);

        return view('admin.online_orders.index', compact('orders', 'metrics', 'outlets', 'selectedOutletId'));
    }

    /**
     * Show detailed order JSON for modal view
     */
    public function showJson($id)
    {
        $user = Auth::user();
        $order = OnlineOrder::with(['customer', 'outlet', 'bill', 'items.product', 'prescriptionUploads.verifiedBy'])->findOrFail($id);

        if (!$user->isAdmin() && $order->outlet_id != $user->outlet_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized cross-outlet access.'], 403);
        }

        return response()->json([
            'success' => true,
            'order' => $order,
        ]);
    }

    /**
     * Pharmacist approves order and generates POS Bill
     */
    public function approve(Request $request, $id)
    {
        $user = Auth::user();
        $order = OnlineOrder::findOrFail($id);

        if (!$user->isAdmin() && $order->outlet_id != $user->outlet_id) {
            abort(403, 'Unauthorized: Cannot confirm orders for another outlet.');
        }

        try {
            $bill = $this->onlineOrderService->approveAndCreatePOSBill($order, $user, $request->notes);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Online Order {$order->order_number} confirmed. POS Bill #{$bill->bill_no} generated.",
                    'bill_id' => $bill->id,
                ]);
            }

            return back()->with('success', "Online Order {$order->order_number} confirmed. POS Bill #{$bill->bill_no} generated.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancel / Reject Online Order
     */
    public function cancel(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $user = Auth::user();
        $order = OnlineOrder::findOrFail($id);

        if (!$user->isAdmin() && $order->outlet_id != $user->outlet_id) {
            abort(403, 'Unauthorized cross-outlet action.');
        }

        try {
            $this->onlineOrderService->cancelOrder($order, $request->reason, $user);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Order {$order->order_number} cancelled and stock reservation released.",
                ]);
            }

            return back()->with('success', "Order {$order->order_number} cancelled and stock reservation released.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }
}
