<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\Outlet;
use App\Models\Rider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DeliveryReportController extends Controller
{
    /**
     * Display Delivery Reports Dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $query = DeliveryOrder::with(['bill', 'customer', 'rider', 'outlet'])
            ->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);

        if (!$user->isAdmin()) {
            $query->where('outlet_id', $user->outlet_id);
            $selectedOutletId = $user->outlet_id;
        } else {
            $selectedOutletId = $request->input('outlet_id');
            if ($selectedOutletId) {
                $query->where('outlet_id', $selectedOutletId);
            }
        }

        // 1. Delivery Register
        $deliveries = (clone $query)->orderBy('created_at', 'desc')->paginate(15);

        // 2. Rider Performance Breakdown
        $riderPerformanceQuery = DB::table('delivery_orders')
            ->join('riders', 'delivery_orders.rider_id', '=', 'riders.id')
            ->whereBetween(DB::raw('DATE(delivery_orders.created_at)'), [$startDate, $endDate]);

        if (!$user->isAdmin()) {
            $riderPerformanceQuery->where('delivery_orders.outlet_id', $user->outlet_id);
        } elseif ($selectedOutletId) {
            $riderPerformanceQuery->where('delivery_orders.outlet_id', $selectedOutletId);
        }

        $riderPerformance = $riderPerformanceQuery->select(
            'riders.name as rider_name',
            'riders.employee_code',
            DB::raw('COUNT(delivery_orders.id) as total_assigned'),
            DB::raw('SUM(CASE WHEN delivery_orders.status = "DELIVERED" THEN 1 ELSE 0 END) as total_delivered'),
            DB::raw('SUM(CASE WHEN delivery_orders.status = "FAILED" THEN 1 ELSE 0 END) as total_failed'),
            DB::raw('SUM(CASE WHEN delivery_orders.status = "DELIVERED" THEN delivery_orders.total_amount ELSE 0 END) as delivered_value'),
            DB::raw('SUM(delivery_orders.cod_amount_collected) as cod_collected')
        )->groupBy('riders.id', 'riders.name', 'riders.employee_code')->get();

        // 3. Outlet Summary
        $outletSummaryQuery = DB::table('delivery_orders')
            ->join('outlets', 'delivery_orders.outlet_id', '=', 'outlets.id')
            ->whereBetween(DB::raw('DATE(delivery_orders.created_at)'), [$startDate, $endDate]);

        if (!$user->isAdmin()) {
            $outletSummaryQuery->where('delivery_orders.outlet_id', $user->outlet_id);
        } elseif ($selectedOutletId) {
            $outletSummaryQuery->where('delivery_orders.outlet_id', $selectedOutletId);
        }

        $outletSummary = $outletSummaryQuery->select(
            'outlets.store_name',
            DB::raw('COUNT(delivery_orders.id) as total_orders'),
            DB::raw('SUM(CASE WHEN delivery_orders.status = "DELIVERED" THEN 1 ELSE 0 END) as delivered_orders'),
            DB::raw('SUM(CASE WHEN delivery_orders.status = "FAILED" THEN 1 ELSE 0 END) as failed_orders'),
            DB::raw('SUM(delivery_orders.total_amount) as total_value'),
            DB::raw('SUM(delivery_orders.cod_amount_collected) as total_cod_collected')
        )->groupBy('outlets.id', 'outlets.store_name')->get();

        // 4. Failed Delivery Analysis
        $failedDeliveries = (clone $query)->where('status', DeliveryOrder::STATUS_FAILED)->get();

        // 5. COD Collection Register
        $codCollections = (clone $query)->where('cod_amount_collected', '>', 0)->get();

        $outlets = $user->isAdmin() ? Outlet::where('status', 'ACTIVE')->get() : collect([]);

        return view('deliveries.reports', compact(
            'deliveries',
            'riderPerformance',
            'outletSummary',
            'failedDeliveries',
            'codCollections',
            'startDate',
            'endDate',
            'outlets',
            'selectedOutletId'
        ));
    }
}
