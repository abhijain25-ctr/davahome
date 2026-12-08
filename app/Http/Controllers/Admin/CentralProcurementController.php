<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\CentralDemandService;
use App\Models\CentralProcurementRun;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Product;

class CentralProcurementController extends Controller
{
    protected CentralDemandService $demandService;

    public function __construct(CentralDemandService $demandService)
    {
        $this->demandService = $demandService;
    }

    public function index()
    {
        $runs = CentralProcurementRun::with(['items.product', 'items.supplier', 'creator', 'approver'])
            ->orderBy('id', 'desc')
            ->paginate(15);

        $pendingIndents = $this->demandService->consolidateOutletDemand();

        return view('admin.central_procurement.index', compact('runs', 'pendingIndents'));
    }

    public function createRun(Request $request)
    {
        $poIds = $request->input('po_ids', []);
        try {
            $run = $this->demandService->createConsolidatedProcurementRun($poIds, Auth::user());
            return redirect()->route('admin.central_procurement.show', $run->id)
                ->with('success', "Consolidated Procurement Run #{$run->run_number} created successfully.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function show($id)
    {
        $run = CentralProcurementRun::with(['items.product', 'items.supplier'])->findOrFail($id);
        $activeSuppliers = Supplier::where('status', 'active')->orderBy('name', 'asc')->get();

        return view('admin.central_procurement.show', compact('run', 'activeSuppliers'));
    }

    public function approve(Request $request, $id)
    {
        $modifications = $request->input('items', []);
        try {
            $res = $this->demandService->approveConsolidatedProcurementRun((int)$id, $modifications, Auth::user());
            return redirect()->route('admin.central_procurement.show', $id)
                ->with('success', "Procurement Run approved! Created " . count($res['supplier_purchases']) . " Supplier POs.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function receiveStock(Request $request, $purchaseId)
    {
        $receivedItems = $request->input('received_items', []);
        try {
            $purchase = $this->demandService->receiveCentralWarehouseSupplierStock((int)$purchaseId, $receivedItems, Auth::user());
            return redirect()->back()->with('success', "Supplier Stock received for PO #{$purchase->purchase_no}. Status: {$purchase->status}.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
