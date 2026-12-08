<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Batch;
use App\Models\LocationStock;
use App\Services\StockTransferService;

class StockTransferController extends Controller
{
    protected StockTransferService $transferService;

    public function __construct(StockTransferService $transferService)
    {
        $this->transferService = $transferService;
    }

    /**
     * Display Stock Transfer List & In-Transit Dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = StockTransfer::with(['items.product', 'items.batch', 'sourceOutlet', 'destinationOutlet']);

        // Outlet scope filtering for non-admin users
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            $userOutletId = $user->outlet_id ?? 1;
            $query->where(function ($q) use ($userOutletId) {
                $q->where('source_outlet_id', $userOutletId)
                  ->orWhere('destination_outlet_id', $userOutletId);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('source_outlet_id')) {
            $query->where('source_outlet_id', $request->source_outlet_id);
        }

        if ($request->filled('destination_outlet_id')) {
            $query->where('destination_outlet_id', $request->destination_outlet_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                  ->orWhere('source_location', 'like', "%{$search}%")
                  ->orWhere('destination_outlet_name', 'like', "%{$search}%");
            });
        }

        $transfers = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();
        $outlets = Outlet::where('status', 'Active')->orWhere('status', 'active')->get();

        $inTransitCount = StockTransfer::whereIn('status', [StockTransfer::STATUS_DISPATCHED, StockTransfer::STATUS_IN_TRANSIT, StockTransfer::STATUS_PARTIAL_RECEIPT])->count();
        $receivedCount = StockTransfer::where('status', StockTransfer::STATUS_RECEIVED)->count();
        $totalCount = StockTransfer::count();

        return view('admin.stock_transfers.index', compact('transfers', 'outlets', 'inTransitCount', 'receivedCount', 'totalCount'));
    }

    /**
     * Dedicated In-Transit Stock Report
     */
    public function inTransitReport(Request $request)
    {
        $filters = $request->only(['source_outlet_id', 'destination_outlet_id', 'status']);
        $inTransitTransfers = $this->transferService->getInTransitReport($filters);
        $outlets = Outlet::all();

        return view('admin.stock_transfers.in_transit_report', compact('inTransitTransfers', 'outlets'));
    }

    /**
     * Show Form to Create Inter-Outlet Transfer.
     */
    public function create()
    {
        $outlets = Outlet::where('status', 'Active')->orWhere('status', 'active')->get();
        return view('admin.stock_transfers.create', compact('outlets'));
    }

    /**
     * Store a New Stock Transfer (DRAFT or DISPATCHED).
     */
    public function store(Request $request)
    {
        $request->validate([
            'source_outlet_id' => 'required|integer',
            'destination_outlet_id' => 'required|integer|different:source_outlet_id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.batch_id' => 'required|integer',
            'items.*.transfer_qty' => 'required|integer|min:1',
        ]);

        try {
            $autoDispatch = $request->has('dispatch_now');
            $data = $request->all();
            $data['status'] = $autoDispatch ? StockTransfer::STATUS_DISPATCHED : StockTransfer::STATUS_DRAFT;

            $transfer = $this->transferService->createTransfer($data);

            if ($autoDispatch) {
                $this->transferService->dispatchTransfer($transfer->id);
                return redirect()->route('admin.stock-transfers.show', $transfer->id)
                    ->with('success', "Stock Transfer {$transfer->transfer_number} created and dispatched! Stock moved to In-Transit.");
            }

            return redirect()->route('admin.stock-transfers.show', $transfer->id)
                ->with('success', "Stock Transfer {$transfer->transfer_number} created in DRAFT mode.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Display Stock Transfer Details.
     */
    public function show($id)
    {
        $transfer = StockTransfer::with(['items.product', 'items.batch', 'sourceOutlet', 'destinationOutlet', 'dispatchedByUser', 'receivedByUser', 'approvedByUser', 'cancelledByUser'])->findOrFail($id);
        return view('admin.stock_transfers.show', compact('transfer'));
    }

    /**
     * Admin/Source Action: Dispatch Transfer to In-Transit.
     */
    public function dispatch(Request $request, $id)
    {
        try {
            $transfer = $this->transferService->dispatchTransfer($id);
            return back()->with('success', "Stock Transfer {$transfer->transfer_number} dispatched! Source stock decremented and moved to In-Transit.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Destination Action: Confirm Receipt (Full or Partial).
     */
    public function receive(Request $request, $id)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer',
            'items.*.received_qty' => 'required|integer|min:0',
        ]);

        try {
            $user = Auth::user();
            $userOutletId = $user ? $user->outlet_id : null;
            $transfer = $this->transferService->receiveStockPartialOrFull($id, $request->items, $user, $userOutletId);

            $msg = ($transfer->status === StockTransfer::STATUS_RECEIVED)
                ? "Stock Transfer {$transfer->transfer_number} FULLY RECEIVED! Destination inventory updated."
                : "Stock Transfer {$transfer->transfer_number} PARTIALLY RECEIVED! Received units added to destination stock; pending units remain In-Transit.";

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancel Transfer before Dispatch.
     */
    public function cancel(Request $request, $id)
    {
        try {
            $transfer = $this->transferService->cancelTransfer($id);
            return back()->with('success', "Stock Transfer {$transfer->transfer_number} has been cancelled.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * API: Search source outlet batches for transfer creation.
     */
    public function searchBatchesApi(Request $request)
    {
        $outletId = (int) $request->get('outlet_id', 1);
        $search = $request->get('q', '');

        $batches = Batch::with('product')
            ->where('status', 'active')
            ->where(function ($query) use ($search) {
                $query->where('batch_no', 'like', "%{$search}%")
                      ->orWhereHas('product', function ($pq) use ($search) {
                          $pq->where('name', 'like', "%{$search}%");
                      });
            })
            ->get();

        $results = [];
        foreach ($batches as $batch) {
            $available = $batch->getStockForOutlet($outletId);
            if ($available > 0) {
                $results[] = [
                    'batch_id' => $batch->id,
                    'product_id' => $batch->product_id,
                    'product_name' => $batch->product ? $batch->product->name : 'Unknown Product',
                    'batch_no' => $batch->batch_no,
                    'expiry_date' => $batch->expiry_date,
                    'mrp' => $batch->mrp,
                    'available_stock' => $available,
                ];
            }
        }

        return response()->json($results);
    }
}
