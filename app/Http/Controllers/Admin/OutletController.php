<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class OutletController extends Controller
{
    /**
     * Display Outlets / Stores Management Page.
     */
    public function index(Request $request)
    {
        $query = Outlet::with(['pharmacistUser', 'staff'])->latest();

        // 1. SEARCH FILTER (Store Code, Store Name, City, GSTIN)
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('store_code', 'like', "%{$search}%")
                  ->orWhere('store_name', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('gstin', 'like', "%{$search}%");
            });
        }

        // 2. STATUS FILTER
        if ($request->filled('status') && $request->input('status') !== 'All') {
            $query->where('status', $request->input('status'));
        }

        // 3. STORE TYPE FILTER
        if ($request->filled('store_type') && $request->input('store_type') !== 'All') {
            $query->where('store_type', $request->input('store_type'));
        }

        // 4. STATE FILTER
        if ($request->filled('state') && $request->input('state') !== 'All') {
            $query->where('state', $request->input('state'));
        }

        $outlets = $query->get();

        // Summary Cards Data
        $totalOutlets = Outlet::count();
        $activeOutlets = Outlet::where('status', 'Active')->count();
        $inactiveOutlets = Outlet::where('status', 'Inactive')->count();
        $totalPharmacists = User::where('role', 'pharmacist')->count();

        return view('admin.outlets.index', compact(
            'outlets', 'totalOutlets', 'activeOutlets', 'inactiveOutlets', 'totalPharmacists'
        ));
    }

    /**
     * Dedicated Outlet Dashboard Page for a specific Outlet.
     */
    public function show(Request $request, $id)
    {
        $outlet = Outlet::with(['pharmacistUser', 'staff'])->findOrFail($id);

        $now = \Carbon\Carbon::now('Asia/Kolkata');

        // Real Database KPI Calculations for this specific Outlet
        $todaySales = \App\Models\Bill::where('store_id', $outlet->id)
            ->where('status', 'Completed')
            ->whereDate('bill_date', $now->toDateString())
            ->sum('net_amount');

        $monthlySales = \App\Models\Bill::where('store_id', $outlet->id)
            ->where('status', 'Completed')
            ->whereMonth('bill_date', $now->month)
            ->whereYear('bill_date', $now->year)
            ->sum('net_amount');

        $availableCash = \App\Services\OutletCashService::getAvailableCash($outlet->id);
        $todayCollection = \App\Services\OutletCashService::getTodayCollection($outlet->id);
        $pendingTotals = \App\Services\OutletCashService::getPendingTotals($outlet->id);

        $batches = \App\Models\Batch::with('product')->get();
        $currentStock = $batches->sum('stock_qty');
        $stockValue = $batches->sum(function ($b) {
            return $b->stock_qty * ($b->discounted_price ?: $b->mrp);
        });

        $lowStockCount = $batches->where('stock_qty', '<=', 10)->count();
        $nearExpiryCount = $batches->filter(function ($b) use ($now) {
            $exp = \Carbon\Carbon::parse($b->expiry_date);
            return $exp->gte($now) && $exp->lte($now->copy()->addDays(90));
        })->count();

        $completedBills = \App\Models\Bill::where('store_id', $outlet->id)->where('status', 'Completed')->get();
        $taxableSales = round($completedBills->sum('taxable_amount') ?: ($completedBills->sum('net_amount') / 1.12), 2);
        $totalGst = round($completedBills->sum('gst_amount') ?: ($completedBills->sum('net_amount') - $taxableSales), 2);

        $recentBills = \App\Models\Bill::where('store_id', $outlet->id)->latest()->take(10)->get();
        $applicableOffers = \App\Models\Offer::whereHas('outlets', function ($q) use ($outlet) {
            $q->where('outlets.id', $outlet->id);
        })->orWhereDoesntHave('outlets')->get();

        $activeTab = $request->input('tab', 'overview');

        return view('admin.outlets.show', compact(
            'outlet', 'todaySales', 'monthlySales', 'availableCash', 'todayCollection',
            'pendingTotals', 'currentStock', 'stockValue', 'lowStockCount', 'nearExpiryCount',
            'taxableSales', 'totalGst', 'recentBills', 'applicableOffers', 'batches', 'activeTab'
        ));
    }

    /**
     * Store New Outlet with Pharmacist Account.
     */
    public function store(Request $request)
    {
        $request->validate([
            'store_code' => 'required|string|max:50|unique:outlets,store_code',
            'store_name' => 'required|string|max:255',
            'store_type' => 'required|string|max:100',
            'status' => 'required|in:Active,Inactive',
            'address_line_1' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'pincode' => 'required|string|max:20',
            'mobile' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'gstin' => 'required|string|max:50',
            'username' => 'required|string|max:100|unique:users,username',
            'password' => 'required|string|min:6',
        ]);

        $outlet = Outlet::create([
            'store_code' => strtoupper(trim($request->store_code)),
            'store_name' => trim($request->store_name),
            'store_type' => $request->store_type,
            'status' => $request->status,
            'address_line_1' => trim($request->address_line_1),
            'address_line_2' => trim($request->address_line_2),
            'city' => trim($request->city),
            'state' => trim($request->state),
            'pincode' => trim($request->pincode),
            'mobile' => trim($request->mobile),
            'landline' => trim($request->landline),
            'email' => trim($request->email),
            'gstin' => strtoupper(trim($request->gstin)),
            'state_of_supply' => trim($request->state_of_supply ?: $request->state),
            'fssai_no' => trim($request->fssai_no),
            'drug_license_20' => trim($request->drug_license_20),
            'drug_license_21' => trim($request->drug_license_21),
            'drug_license_20_valid_until' => trim($request->drug_license_20_valid_until),
            'drug_license_21_valid_until' => trim($request->drug_license_21_valid_until),
        ]);

        // Create associated Pharmacist User Account
        User::create([
            'name' => $outlet->store_name . ' Pharmacist',
            'username' => trim($request->username),
            'email' => $outlet->email ?: (strtolower($outlet->store_code) . '@davahome.com'),
            'password' => Hash::make($request->password),
            'role' => 'pharmacist',
            'phone' => $outlet->mobile,
            'status' => strtolower($outlet->status),
            'outlet_id' => $outlet->id,
        ]);

        return redirect()->route('admin.outlets.index', ['selected_id' => $outlet->id])
            ->with('success', "Outlet '{$outlet->store_name}' ({$outlet->store_code}) created successfully!");
    }

    /**
     * Update Existing Outlet & Credentials.
     */
    public function update(Request $request, $id)
    {
        $outlet = Outlet::findOrFail($id);

        $request->validate([
            'store_code' => ['required', 'string', 'max:50', Rule::unique('outlets', 'store_code')->ignore($outlet->id)],
            'store_name' => 'required|string|max:255',
            'store_type' => 'required|string|max:100',
            'status' => 'required|in:Active,Inactive',
            'address_line_1' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'pincode' => 'required|string|max:20',
            'mobile' => 'required|string|max:20',
            'gstin' => 'required|string|max:50',
        ]);

        $outlet->update([
            'store_code' => strtoupper(trim($request->store_code)),
            'store_name' => trim($request->store_name),
            'store_type' => $request->store_type,
            'status' => $request->status,
            'address_line_1' => trim($request->address_line_1),
            'address_line_2' => trim($request->address_line_2 ?? ''),
            'city' => trim($request->city),
            'state' => trim($request->state),
            'pincode' => trim($request->pincode),
            'mobile' => trim($request->mobile),
            'landline' => trim($request->landline ?? ''),
            'email' => trim($request->email ?? ''),
            'gstin' => strtoupper(trim($request->gstin)),
            'state_of_supply' => trim($request->state_of_supply ?: $request->state),
            'fssai_no' => trim($request->fssai_no ?? ''),
            'drug_license_20' => trim($request->drug_license_20 ?? ''),
            'drug_license_21' => trim($request->drug_license_21 ?? ''),
            'drug_license_20_valid_until' => trim($request->drug_license_20_valid_until ?? ''),
            'drug_license_21_valid_until' => trim($request->drug_license_21_valid_until ?? ''),
        ]);

        // Sync Pharmacist User Status & Credentials
        $pharmaUser = User::where('outlet_id', $outlet->id)->where('role', 'pharmacist')->first();
        if ($pharmaUser) {
            $pharmaUser->status = strtolower($outlet->status);

            if ($request->filled('username')) {
                $request->validate([
                    'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($pharmaUser->id)],
                ]);
                $pharmaUser->username = trim($request->username);
            }

            if ($request->filled('password')) {
                $request->validate(['password' => 'string|min:6']);
                $pharmaUser->password = Hash::make($request->password);
            }

            $pharmaUser->save();
        }

        return redirect()->back()
            ->with('success', "Outlet '{$outlet->store_name}' updated successfully!");
    }

    /**
     * Toggle or set Outlet Status (Active / Inactive).
     * Restricts assigned pharmacist login if Inactive, preserving all historical data.
     */
    public function toggleStatus(Request $request, $id)
    {
        $outlet = Outlet::findOrFail($id);
        $newStatus = $request->input('status', $outlet->status === 'Active' ? 'Inactive' : 'Active');

        $outlet->status = $newStatus;
        $outlet->save();

        // Sync Pharmacist User Status
        $pharmaUser = User::where('outlet_id', $outlet->id)->where('role', 'pharmacist')->first();
        if ($pharmaUser) {
            $pharmaUser->status = strtolower($newStatus);
            $pharmaUser->save();
        }

        $msg = $newStatus === 'Active' 
            ? "Outlet '{$outlet->store_name}' ({$outlet->store_code}) is now ACTIVE." 
            : "Outlet '{$outlet->store_name}' ({$outlet->store_code}) is now INACTIVE. Assigned pharmacist access has been restricted.";

        return redirect()->route('admin.outlets.index', ['selected_id' => $outlet->id])
            ->with('success', $msg);
    }

    /**
     * Safe Outlet Delete / Archive System.
     * Permanently deletes ONLY empty dummy/test outlets with no historical business records.
     * Blocks deletion and enforces Deactivate/Archive if historical business data exists.
     */
    public function destroy(Request $request, $id)
    {
        $outlet = Outlet::findOrFail($id);

        // 1. Check for historical business transactions
        $billsCount = \App\Models\Bill::where('store_id', $outlet->id)->count();
        $returnsCount = \App\Models\BillReturn::where('store_id', $outlet->id)->count();
        $cashTxCount = \App\Models\OutletCashTransaction::where('outlet_id', $outlet->id)->count();
        $dailyClosingsCount = \App\Models\OutletDailyClosing::where('outlet_id', $outlet->id)->count();
        $purchasesCount = \App\Models\Purchase::where('store_id', $outlet->id)->count();
        $purchaseOrdersCount = \App\Models\PurchaseOrder::where('outlet_id', $outlet->id)->count();
        $stockTransfersCount = \App\Models\StockTransfer::where('source_outlet_id', $outlet->id)
            ->orWhere('destination_outlet_id', $outlet->id)->count();

        $totalHistoricalRecords = $billsCount + $returnsCount + $cashTxCount + $dailyClosingsCount + $purchasesCount + $purchaseOrdersCount + $stockTransfersCount;

        if ($totalHistoricalRecords > 0) {
            $msg = "CANNOT DELETE OUTLET '{$outlet->store_name}' ({$outlet->store_code}): This outlet contains {$totalHistoricalRecords} historical business records (sales, cash, purchases, or indents). To restrict operations, please use DEACTIVATE / ARCHIVE instead.";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'code' => 'DELETE_BLOCKED', 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        // 2. Validate Store Code Confirmation
        $confirmCode = strtoupper(trim($request->input('confirm_store_code')));
        if ($confirmCode !== $outlet->store_code) {
            $msg = "Deletion failed: Confirmation store code '{$confirmCode}' did not match '{$outlet->store_code}'.";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        // 3. Remove non-historical outlet configuration & assigned pharmacist account safely in DB transaction
        $storeCode = $outlet->store_code;
        $storeName = $outlet->store_name;

        \Illuminate\Support\Facades\DB::transaction(function () use ($outlet, $storeCode, $storeName) {
            $pharmaUsers = User::where('outlet_id', $outlet->id)->get();
            foreach ($pharmaUsers as $pu) {
                $pu->delete();
            }

            Staff::where('outlet_id', $outlet->id)->delete();
            $outlet->delete();

            log_activity('Outlet', 'Delete Outlet', "Permanently deleted empty test outlet {$storeName} ({$storeCode}).");
        });

        $successMsg = "Outlet '{$storeName}' ({$storeCode}) deleted successfully!";
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $successMsg]);
        }

        return redirect()->route('admin.outlets.index')->with('success', $successMsg);
    }

    /**
     * API JSON Details with Historical Business Data Guard.
     */
    public function showJson($id)
    {
        $outlet = Outlet::with(['pharmacistUser', 'staff'])->findOrFail($id);

        $billsCount = \App\Models\Bill::where('store_id', $outlet->id)->count();
        $returnsCount = \App\Models\BillReturn::where('store_id', $outlet->id)->count();
        $cashTxCount = \App\Models\OutletCashTransaction::where('outlet_id', $outlet->id)->count();
        $dailyClosingsCount = \App\Models\OutletDailyClosing::where('outlet_id', $outlet->id)->count();
        $purchasesCount = \App\Models\Purchase::where('store_id', $outlet->id)->count();
        $purchaseOrdersCount = \App\Models\PurchaseOrder::where('outlet_id', $outlet->id)->count();
        $stockTransfersCount = \App\Models\StockTransfer::where('source_outlet_id', $outlet->id)
            ->orWhere('destination_outlet_id', $outlet->id)->count();

        $totalHistorical = $billsCount + $returnsCount + $cashTxCount + $dailyClosingsCount + $purchasesCount + $purchaseOrdersCount + $stockTransfersCount;

        return response()->json([
            'success' => true,
            'outlet' => $outlet,
            'pharmacist_username' => $outlet->pharmacistUser->username ?? '',
            'has_historical_data' => $totalHistorical > 0,
            'historical_count' => $totalHistorical,
        ]);
    }

    /**
     * Store Staff Member for an Outlet.
     */
    public function storeStaff(Request $request, $outletId)
    {
        $outlet = Outlet::findOrFail($outletId);

        $request->validate([
            'employee_id' => [
                'required', 'string', 'max:50',
                Rule::unique('staff')->where(function ($q) use ($outletId) {
                    return $q->where('outlet_id', $outletId);
                })
            ],
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'date_of_joining' => 'required|date',
            'role' => 'required|string|max:100',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        Staff::create([
            'outlet_id' => $outlet->id,
            'employee_id' => strtoupper(trim($request->employee_id)),
            'name' => trim($request->name),
            'phone' => trim($request->phone),
            'email' => trim($request->email),
            'date_of_joining' => $request->date_of_joining,
            'role' => $request->role,
            'status' => $request->status,
        ]);

        return redirect()->route('admin.outlets.index', ['selected_id' => $outlet->id])
            ->with('success', "Staff member '{$request->name}' added to {$outlet->store_name}!");
    }

    /**
     * Update or Deactivate Staff Member.
     */
    public function updateStaff(Request $request, $outletId, $staffId)
    {
        $staff = Staff::where('outlet_id', $outletId)->findOrFail($staffId);

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'role' => 'required|string|max:100',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        $staff->update([
            'name' => trim($request->name),
            'phone' => trim($request->phone),
            'email' => trim($request->email),
            'role' => $request->role,
            'status' => $request->status,
        ]);

        return redirect()->route('admin.outlets.index', ['selected_id' => $outletId])
            ->with('success', "Staff member '{$staff->name}' updated!");
    }
}
