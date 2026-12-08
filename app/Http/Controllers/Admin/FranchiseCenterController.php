<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\FranchiseRoyaltyRule;
use App\Models\FranchiseSettlement;
use App\Models\FranchiseLedger;
use App\Models\FranchiseAuditLog;
use App\Services\FranchiseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class FranchiseCenterController extends Controller
{
    protected FranchiseService $franchiseService;

    public function __construct(FranchiseService $franchiseService)
    {
        $this->franchiseService = $franchiseService;
    }

    /**
     * Display Franchise Control Center Dashboard.
     */
    public function index(Request $request)
    {
        $franchises = Outlet::franchise()->with(['activeRoyaltyRule', 'settlements', 'franchiseLedgers'])->get();
        $totalOutlets = $franchises->count();
        $activeOutlets = $franchises->where('franchise_status', 'ACTIVE')->count();

        $totalRoyaltyCalculated = FranchiseSettlement::sum('royalty_amount_calculated');
        $totalRoyaltyCollected = FranchiseSettlement::sum('paid_amount');
        $totalOutstanding = FranchiseSettlement::sum('outstanding_amount');

        return view('admin.franchise.index', compact(
            'franchises',
            'totalOutlets',
            'activeOutlets',
            'totalRoyaltyCalculated',
            'totalRoyaltyCollected',
            'totalOutstanding'
        ));
    }

    /**
     * Store new Franchise Outlet.
     */
    public function store(Request $request)
    {
        $request->validate([
            'store_code' => 'required|string|unique:outlets,store_code',
            'store_name' => 'required|string|max:255',
            'franchise_code' => 'required|string|unique:outlets,franchise_code',
            'franchise_owner' => 'required|string|max:255',
            'legal_entity' => 'nullable|string|max:255',
            'territory_area' => 'nullable|string|max:255',
            'pincode' => 'nullable|string|max:10',
            'mobile' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'gstin' => 'nullable|string|max:20',
            'one_time_fee' => 'nullable|numeric|min:0',
            'security_deposit' => 'nullable|numeric|min:0',
            'royalty_percentage' => 'nullable|numeric|min:0|max:100',
            'mandatory_procurement' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($request) {
            $outlet = Outlet::create([
                'store_code' => $request->store_code,
                'store_name' => $request->store_name,
                'store_type' => 'Franchise',
                'franchise_status' => 'DRAFT',
                'franchise_code' => $request->franchise_code,
                'franchise_owner' => $request->franchise_owner,
                'legal_entity' => $request->legal_entity,
                'territory_area' => $request->territory_area,
                'pincode' => $request->pincode ?? '302001',
                'address_line_1' => $request->address_line_1 ?? 'Franchise Premises',
                'city' => $request->city ?? 'Jaipur',
                'state' => $request->state ?? 'Rajasthan',
                'mobile' => $request->mobile ?? '9876543210',
                'email' => $request->email,
                'gstin' => $request->gstin ?? '08AALCV4046K1Z0',
                'one_time_fee' => $request->one_time_fee ?? 0.00,
                'security_deposit' => $request->security_deposit ?? 0.00,
                'mandatory_procurement' => $request->boolean('mandatory_procurement', true),
                'status' => 'Active',
            ]);

            // Default Royalty Rule
            FranchiseRoyaltyRule::create([
                'outlet_id' => $outlet->id,
                'royalty_percentage' => $request->royalty_percentage ?? 3.00,
                'fixed_monthly_fee' => 0.00,
                'calculation_base' => 'TAXABLE_SALES',
                'effective_from' => now()->toDateString(),
                'is_active' => true,
                'created_by' => Auth::id() ?? 1,
            ]);

            FranchiseAuditLog::create([
                'outlet_id' => $outlet->id,
                'event_type' => 'FRANCHISE_CREATED',
                'new_values' => $outlet->toArray(),
                'performed_by' => Auth::id() ?? 1,
                'reason' => 'Initial Franchise Onboarding',
            ]);
        });

        return redirect()->route('admin.franchise.index')->with('success', 'Franchise Outlet created successfully in DRAFT status.');
    }

    /**
     * Update Franchise Status Lifecycle.
     */
    public function updateStatus(Request $request, Outlet $outlet)
    {
        $request->validate([
            'status' => 'required|string',
            'reason' => 'nullable|string',
        ]);

        try {
            $this->franchiseService->transitionStatus($outlet, $request->status, Auth::user(), $request->reason);
            return redirect()->back()->with('success', "Franchise status successfully changed to {$request->status}.");
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Configure Royalty Rule for Outlet.
     */
    public function updateRoyaltyRule(Request $request, Outlet $outlet)
    {
        $request->validate([
            'royalty_percentage' => 'required|numeric|min:0|max:100',
            'fixed_monthly_fee' => 'nullable|numeric|min:0',
            'calculation_base' => 'required|in:TAXABLE_SALES,NET_SALES_INCL_GST',
        ]);

        DB::transaction(function () use ($request, $outlet) {
            // Deactivate existing rules
            FranchiseRoyaltyRule::where('outlet_id', $outlet->id)->update(['is_active' => false, 'effective_to' => now()->toDateString()]);

            FranchiseRoyaltyRule::create([
                'outlet_id' => $outlet->id,
                'royalty_percentage' => $request->royalty_percentage,
                'fixed_monthly_fee' => $request->fixed_monthly_fee ?? 0.00,
                'calculation_base' => $request->calculation_base,
                'effective_from' => now()->toDateString(),
                'is_active' => true,
                'created_by' => Auth::id() ?? 1,
            ]);
        });

        return redirect()->back()->with('success', 'Royalty Rule updated successfully.');
    }

    /**
     * Calculate and generate Settlement for a period.
     */
    public function calculateSettlement(Request $request, Outlet $outlet)
    {
        $request->validate([
            'period_name' => 'required|string',
            'period_start' => 'required|date',
            'period_end' => 'required|date',
        ]);

        try {
            $settlement = $this->franchiseService->generateSettlement(
                $outlet,
                $request->period_name,
                $request->period_start,
                $request->period_end,
                Auth::user()
            );

            return redirect()->back()->with('success', "Settlement generated for period {$settlement->period_name}. Payable: ₹" . number_format($settlement->total_payable, 2));
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Record payment received for a settlement.
     */
    public function recordPayment(Request $request, FranchiseSettlement $settlement)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_mode' => 'nullable|string',
            'reason' => 'nullable|string',
        ]);

        try {
            $this->franchiseService->recordSettlementPayment(
                $settlement,
                (float)$request->amount,
                $request->payment_mode ?? 'BANK_TRANSFER',
                $request->reason,
                Auth::user()
            );

            return redirect()->back()->with('success', 'Franchise payment recorded successfully.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * View Franchise Ledger.
     */
    public function ledger(Outlet $outlet)
    {
        $ledgers = FranchiseLedger::where('outlet_id', $outlet->id)->orderBy('id', 'desc')->paginate(25);
        $settlements = FranchiseSettlement::where('outlet_id', $outlet->id)->orderBy('id', 'desc')->get();
        return view('admin.franchise.ledger', compact('outlet', 'ledgers', 'settlements'));
    }

    /**
     * Store Franchise Price Rule.
     */
    public function storePriceRule(Request $request)
    {
        $request->validate([
            'outlet_id' => 'nullable|exists:outlets,id',
            'product_id' => 'nullable|exists:products,id',
            'price_type' => 'required|in:MARKUP_PERCENT,CUSTOM_MRP,CUSTOM_SELLING_PRICE',
            'override_value' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
        ]);

        $rule = \App\Models\FranchisePriceRule::create([
            'outlet_id' => $request->outlet_id,
            'product_id' => $request->product_id,
            'price_type' => $request->price_type,
            'override_value' => $request->override_value,
            'effective_from' => $request->effective_from,
            'effective_to' => $request->effective_to,
            'is_active' => true,
            'approved_by' => Auth::id() ?? 1,
        ]);

        return redirect()->back()->with('success', 'Franchise Price Rule created successfully.');
    }

    /**
     * Store Territory.
     */
    public function storeTerritory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:franchise_territories,name',
            'code' => 'required|string|unique:franchise_territories,code',
            'pincode_start' => 'nullable|string|max:10',
            'pincode_end' => 'nullable|string|max:10',
            'assigned_outlet_id' => 'nullable|exists:outlets,id',
        ]);

        $overlaps = $this->franchiseService->checkTerritoryOverlap($request->pincode_start ?? '0', $request->pincode_end ?? '0');

        $territory = \App\Models\FranchiseTerritory::create([
            'name' => $request->name,
            'code' => $request->code,
            'pincode_start' => $request->pincode_start,
            'pincode_end' => $request->pincode_end,
            'assigned_outlet_id' => $request->assigned_outlet_id,
            'status' => 'ACTIVE',
        ]);

        $msg = 'Territory created successfully.';
        if (!empty($overlaps)) {
            $msg .= ' Note: Pincode range overlaps with ' . count($overlaps) . ' existing territory(ies).';
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Renew Franchise Agreement.
     */
    public function renewAgreement(Request $request, Outlet $outlet)
    {
        $request->validate([
            'new_end_date' => 'required|date|after:today',
            'renewal_fee' => 'nullable|numeric|min:0',
        ]);

        try {
            $this->franchiseService->renewAgreement($outlet, $request->new_end_date, $request->renewal_fee, Auth::user());
            return redirect()->back()->with('success', "Franchise agreement renewed until {$request->new_end_date}.");
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Recalculate / Reverse Closed Settlement.
     */
    public function recalculateSettlement(Request $request, FranchiseSettlement $settlement)
    {
        $request->validate([
            'reason' => 'required|string|min:5',
        ]);

        try {
            $this->franchiseService->recalculateSettlement($settlement, Auth::user(), $request->reason);
            return redirect()->back()->with('success', 'Settlement recalculated successfully.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Franchise Reports API / Endpoint.
     */
    public function reports(Request $request)
    {
        $type = $request->input('report_type', 'sales');
        $outletId = $request->input('outlet_id');
        $user = Auth::user();

        try {
            $data = match ($type) {
                'sales' => $this->franchiseService->generateFranchiseSalesReport($user, $outletId, $request->startDate, $request->endDate),
                'purchases' => $this->franchiseService->generateFranchisePurchaseReport($user, $outletId, $request->startDate, $request->endDate),
                'royalty' => $this->franchiseService->generateRoyaltyReport($user, $outletId, $request->startDate, $request->endDate),
                'settlement' => $this->franchiseService->generateSettlementReport($user, $outletId, $request->startDate, $request->endDate),
                'outstanding' => $this->franchiseService->generateOutstandingReport($user, $outletId),
                'compliance' => $this->franchiseService->generateProcurementComplianceReport($user, $outletId),
                'territory' => $this->franchiseService->generateTerritoryReport($user),
                'agreement' => $this->franchiseService->generateAgreementExpiryReport($user),
                'returns' => $this->franchiseService->generateFranchiseReturnsReport($user, $outletId, $request->startDate, $request->endDate),
                'margin' => $this->franchiseService->generateFranchiseMarginReport($user, $outletId, $request->startDate, $request->endDate),
                default => throw new InvalidArgumentException("Unknown report type: {$type}"),
            };

            return response()->json([
                'success' => true,
                'report_type' => $type,
                'data' => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e instanceof \Illuminate\Auth\Access\AuthorizationException ? 403 : 400);
        }
    }
}
