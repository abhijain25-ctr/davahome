<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\PurchaseSuggestion;
use App\Models\Supplier;
use App\Services\AutoReorderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProcurementSuggestionController extends Controller
{
    protected AutoReorderService $reorderService;

    public function __construct(AutoReorderService $reorderService)
    {
        $this->reorderService = $reorderService;
    }

    /**
     * Admin Procurement Suggestion Workspace
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            abort(403, 'UNAUTHORIZED ACCESS: Admin access required.');
        }

        $query = PurchaseSuggestion::with(['product', 'supplier', 'outlet', 'purchase', 'dismisser', 'creator'])
            ->orderBy('id', 'desc');

        // Filter by Supplier
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->input('supplier_id'));
        }

        // Filter by Priority
        if ($request->filled('priority')) {
            $query->where('priority', strtoupper($request->input('priority')));
        }

        // Filter by Status
        if ($request->filled('status')) {
            $statusInput = strtoupper($request->input('status'));
            if ($statusInput === 'MAPPING_REQUIRED') {
                $query->where('status', 'MAPPING REQUIRED');
            } elseif ($statusInput === 'ALREADY_IN_PO') {
                $query->where('status', 'ALREADY IN DRAFT PO');
            } elseif ($statusInput === 'DRAFT_CREATED') {
                $query->where('status', 'DRAFT PO CREATED');
            } else {
                $query->where('status', $statusInput);
            }
        } else {
            // Default filter: active suggestions (not dismissed or already created) unless requested
            if (!$request->has('show_all')) {
                $query->whereIn('status', ['SUGGESTED', 'MAPPING REQUIRED', 'ALREADY IN DRAFT PO']);
            }
        }

        // Filter by Search (Product Name or SKU)
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%")
                         ->orWhere('product_code', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Mapping Required
        if ($request->boolean('mapping_required')) {
            $query->where(function ($q) {
                $q->whereNull('supplier_id')
                  ->orWhere('status', 'MAPPING REQUIRED');
            });
        }

        $suggestions = $query->paginate(20)->withQueryString();

        // Statistics
        $totalPending = PurchaseSuggestion::whereIn('status', ['SUGGESTED', 'MAPPING REQUIRED', 'ALREADY IN DRAFT PO'])->count();
        $mappingRequiredCount = PurchaseSuggestion::where(function ($q) {
            $q->whereNull('supplier_id')->orWhere('status', 'MAPPING REQUIRED');
        })->whereIn('status', ['SUGGESTED', 'MAPPING REQUIRED'])->count();
        $totalSuggestedQty = PurchaseSuggestion::whereIn('status', ['SUGGESTED', 'MAPPING REQUIRED'])->sum('suggested_qty');
        $dismissedCount = PurchaseSuggestion::where('status', 'DISMISSED')->count();

        $activeSuppliers = Supplier::where('status', 'active')->orderBy('name', 'asc')->get();
        $outlets = Outlet::where('status', 'active')->get();

        return view('admin.procurement_suggestions.index', compact(
            'suggestions',
            'totalPending',
            'mappingRequiredCount',
            'totalSuggestedQty',
            'dismissedCount',
            'activeSuppliers',
            'outlets'
        ));
    }

    /**
     * Run Manual Auto Reorder Scan
     */
    public function generate(Request $request)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            return redirect()->back()->with('error', 'UNAUTHORIZED ACCESS: Only Admin can run reorder scan.');
        }

        try {
            $suggestions = $this->reorderService->generateSuggestions(null, 'USER', $user);
            return redirect()->route('admin.procurement_suggestions.index')
                ->with('success', "Reorder scan completed successfully. Processed " . count($suggestions) . " suggestions.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Create Draft POs from Selected Suggestions
     */
    public function createDraftPOs(Request $request)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            return redirect()->back()->with('error', 'UNAUTHORIZED ACCESS: Only Admin can create draft POs.');
        }

        $ids = $request->input('suggestion_ids', []);
        if (empty($ids)) {
            return redirect()->back()->with('error', 'Please select at least one suggestion to generate Draft PO.');
        }

        try {
            $createdPurchases = $this->reorderService->createDraftPOsFromSuggestions($ids, $user);
            return redirect()->route('admin.procurement_suggestions.index')
                ->with('success', "Successfully generated " . count($createdPurchases) . " Supplier Draft Purchase Orders.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Dismiss / Ignore Suggestion
     */
    public function dismiss(Request $request, $id)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            return redirect()->back()->with('error', 'UNAUTHORIZED ACCESS: Only Admin can dismiss suggestions.');
        }

        $reason = $request->input('reason', '');
        try {
            $suggestion = $this->reorderService->dismissSuggestion((int) $id, $reason, $user);
            return redirect()->back()->with('success', "Suggestion #{$suggestion->suggestion_number} dismissed.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Assign / Update Supplier for Suggestion
     */
    public function assignSupplier(Request $request, $id)
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            return redirect()->back()->with('error', 'UNAUTHORIZED ACCESS: Only Admin can assign suppliers.');
        }

        $supplierId = $request->input('supplier_id');
        if (!$supplierId) {
            return redirect()->back()->with('error', 'Please select a supplier.');
        }

        try {
            $suggestion = $this->reorderService->assignSupplier((int) $id, (int) $supplierId, $user);
            return redirect()->back()->with('success', "Supplier assigned to Suggestion #{$suggestion->suggestion_number}.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
