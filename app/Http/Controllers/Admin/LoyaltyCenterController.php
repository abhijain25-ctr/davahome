<?php

namespace App\Http/Controllers/Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerLoyaltyAccount;
use App\Models\LoyaltyPointLedger;
use App\Models\LoyaltySetting;
use App\Models\MembershipTier;
use App\Models\Outlet;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoyaltyCenterController extends Controller
{
    protected LoyaltyService $loyaltyService;

    public function __construct(LoyaltyService $loyaltyService)
    {
        $this->loyaltyService = $loyaltyService;
    }

    /**
     * Display Loyalty Center Dashboard
     */
    public function index(Request $request)
    {
        $settings = LoyaltySetting::getActiveSettings();
        $tiers = MembershipTier::orderBy('sort_order', 'asc')->get();

        $searchCustomer = trim($request->input('customer_search', ''));
        $selectedOutlet = $request->input('outlet_id');

        $query = CustomerLoyaltyAccount::with(['customer', 'tier']);

        if (!empty($searchCustomer)) {
            $query->whereHas('customer', function ($q) use ($searchCustomer) {
                $q->where('name', 'LIKE', "%{$searchCustomer}%")
                  ->orWhere('phone', 'LIKE', "%{$searchCustomer}%");
            });
        }

        $accounts = $query->paginate(20)->withQueryString();

        // Reports & Liabilities Summary
        $totalMembers = CustomerLoyaltyAccount::count();
        $membersByTier = CustomerLoyaltyAccount::selectRaw('tier_id, count(*) as total')
            ->groupBy('tier_id')
            ->get()
            ->pluck('total', 'tier_id');

        $totalPointsEarned = CustomerLoyaltyAccount::sum('total_points_earned');
        $totalPointsRedeemed = CustomerLoyaltyAccount::sum('total_points_redeemed');
        $outstandingBalance = CustomerLoyaltyAccount::sum('current_balance');
        $estimatedLiabilityValue = $outstandingBalance * $settings->redemption_value_per_point;

        $recentLedgers = LoyaltyPointLedger::with(['customer', 'outlet', 'creator'])
            ->latest('id')
            ->limit(30)
            ->get();

        $outlets = Outlet::where('is_active', true)->get();

        return view('admin.loyalty.index', compact(
            'settings',
            'tiers',
            'accounts',
            'totalMembers',
            'membersByTier',
            'totalPointsEarned',
            'totalPointsRedeemed',
            'outstandingBalance',
            'estimatedLiabilityValue',
            'recentLedgers',
            'outlets'
        ));
    }

    /**
     * Update Loyalty Program Settings
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'program_name' => 'required|string|max:100',
            'earn_amount_per_point' => 'required|numeric|min:1',
            'redemption_value_per_point' => 'required|numeric|min:0.01',
            'min_qualifying_amount' => 'required|numeric|min:0',
        ]);

        $settings = LoyaltySetting::getActiveSettings();
        $settings->update([
            'program_name' => $request->input('program_name'),
            'is_enabled' => $request->boolean('is_enabled', false),
            'earn_amount_per_point' => (float) $request->input('earn_amount_per_point'),
            'redemption_value_per_point' => (float) $request->input('redemption_value_per_point'),
            'min_qualifying_amount' => (float) $request->input('min_qualifying_amount'),
            'allow_cross_outlet_redemption' => $request->boolean('allow_cross_outlet_redemption', true),
            'updated_by' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Loyalty program settings updated successfully.');
    }

    /**
     * Save / Update Membership Tier
     */
    public function saveTier(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50',
            'code' => 'required|string|max:50',
            'min_spend' => 'required|numeric|min:0',
            'earn_multiplier' => 'required|numeric|min:0.1',
        ]);

        MembershipTier::updateOrCreate(
            ['code' => strtoupper($request->input('code'))],
            [
                'name' => strtoupper($request->input('name')),
                'min_spend' => (float) $request->input('min_spend'),
                'earn_multiplier' => (float) $request->input('earn_multiplier'),
                'bonus_points_on_tier_up' => (float) $request->input('bonus_points_on_tier_up', 0),
                'is_active' => $request->boolean('is_active', true),
                'sort_order' => (int) $request->input('sort_order', 1),
            ]
        );

        return redirect()->back()->with('success', 'Membership tier updated successfully.');
    }

    /**
     * Execute Manual Points Adjustment (Admin Only)
     */
    public function adjustPoints(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'points' => 'required|numeric',
            'reason' => 'required|string|min:5|max:255',
        ]);

        try {
            $this->loyaltyService->manualAdjustment(
                (int) $request->input('customer_id'),
                (float) $request->input('points'),
                $request->input('reason'),
                (int) $request->input('outlet_id', 1),
                Auth::user()
            );

            return redirect()->back()->with('success', 'Manual loyalty points adjustment recorded successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Customer Profile Loyalty Details API
     */
    public function getCustomerLoyaltyApi(Request $request, $id)
    {
        $info = $this->loyaltyService->getAccountInfo((int) $id);
        $ledgers = LoyaltyPointLedger::where('customer_id', $id)
            ->with('outlet')
            ->latest('id')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'info' => $info,
            'history' => $ledgers,
        ]);
    }
}
