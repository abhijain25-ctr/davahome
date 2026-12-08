<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Customer;
use App\Services\CentralDemandService;
use App\Services\StockTransferService;

class OutletIncomingStockController extends Controller
{
    protected CentralDemandService $demandService;
    protected StockTransferService $transferService;

    public function __construct(CentralDemandService $demandService, StockTransferService $transferService)
    {
        $this->demandService = $demandService;
        $this->transferService = $transferService;
    }

    /**
     * Part F & K: Pharmacist Incoming Stock Screen & Dashboard Card.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $outletId = $user ? ($user->outlet_id ?? 1) : 1;

        $incomingTransfers = $this->demandService->getIncomingStockForOutlet($outletId);

        $totalIncomingQty = 0;
        $totalCustomerHeldQty = 0;

        foreach ($incomingTransfers as $transfer) {
            $totalIncomingQty += $transfer->in_transit_qty;
            foreach ($transfer->items as $item) {
                $totalCustomerHeldQty += $item->customer_hold_qty;
            }
        }

        return view('outlet.incoming_stock.index', compact('incomingTransfers', 'totalIncomingQty', 'totalCustomerHeldQty', 'outletId'));
    }

    /**
     * Display Incoming Transfer Details.
     */
    public function show($id)
    {
        $user = Auth::user();
        $userOutletId = $user ? ($user->outlet_id ?? 1) : 1;

        $transfer = StockTransfer::with(['items.product', 'items.batch', 'sourceOutlet', 'destinationOutlet', 'dispatchedByUser', 'receivedByUser'])
            ->findOrFail($id);

        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            if ((int)$transfer->destination_outlet_id !== (int)$userOutletId) {
                abort(403, "UNAUTHORIZED ACCESS: Transfer #{$transfer->transfer_number} is destined for outlet #{$transfer->destination_outlet_id}, but user is assigned to outlet #{$userOutletId}.");
            }
        }

        $customers = Customer::orderBy('name')->limit(50)->get();

        return view('outlet.incoming_stock.show', compact('transfer', 'customers'));
    }

    /**
     * Part G, H, I: Pharmacist [ ACCEPT STOCK ] Button Action.
     */
    public function acceptStock(Request $request, $id)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer',
            'items.*.received_qty' => 'required|integer|min:0',
        ]);

        try {
            $user = Auth::user();
            $userOutletId = $user ? ($user->outlet_id ?? 1) : 1;

            $transfer = $this->transferService->receiveStockPartialOrFull($id, $request->items, $user, $userOutletId);

            $msg = ($transfer->status === StockTransfer::STATUS_RECEIVED)
                ? "STOCK ACCEPTED SUCCESSFULLY! All incoming items for Transfer {$transfer->transfer_number} are now available for POS sale."
                : "PARTIAL STOCK ACCEPTED! Received units added to POS available inventory; remaining units stay In-Transit.";

            return redirect()->route('outlet.incoming-stock.index')->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Part J: Reserve Customer Hold on Incoming Item.
     */
    public function reserveCustomerHold(Request $request, $id)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'customer_hold_qty' => 'required|integer|min:1',
            'customer_id' => 'required|integer',
        ]);

        try {
            $customer = Customer::findOrFail($request->customer_id);
            $item = $this->demandService->reserveIncomingStockForCustomer(
                $request->item_id,
                $request->customer_hold_qty,
                $customer->id,
                $customer->name
            );

            return back()->with('success', "Reserved {$request->customer_hold_qty} incoming units for Customer {$customer->name}. Stock will be placed on hold upon acceptance.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
