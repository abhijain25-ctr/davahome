<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Rider;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class RiderManagementController extends Controller
{
    /**
     * Display rider listing.
     */
    public function index(Request $request)
    {
        $authUser = Auth::user();

        $query = Rider::with(['outlet', 'user'])->withCount([
            'deliveryOrders as total_deliveries',
            'deliveryOrders as completed_deliveries' => fn($q) => $q->where('status', 'DELIVERED'),
            'deliveryOrders as failed_deliveries' => fn($q) => $q->where('status', 'FAILED'),
            'deliveryOrders as active_deliveries' => fn($q) => $q->whereIn('status', ['ASSIGNED', 'OUT_FOR_DELIVERY']),
        ]);

        if (!$authUser->isAdmin()) {
            $query->where('outlet_id', $authUser->outlet_id);
            $selectedOutletId = $authUser->outlet_id;
        } else {
            $selectedOutletId = $request->input('outlet_id');
            if ($selectedOutletId) {
                $query->where('outlet_id', $selectedOutletId);
            }
        }

        $riders = $query->orderBy('name', 'asc')->get();
        $outlets = $authUser->isAdmin() ? Outlet::where('status', 'ACTIVE')->get() : collect([]);

        return view('deliveries.riders', compact('riders', 'outlets', 'selectedOutletId'));
    }

    /**
     * Store a newly created rider.
     */
    public function store(Request $request)
    {
        $authUser = Auth::user();

        $outletId = $authUser->isAdmin() ? ($request->input('outlet_id') ?: $authUser->outlet_id) : $authUser->outlet_id;

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'employee_code' => ['required', 'string', 'max:50', Rule::unique('riders')->where('outlet_id', $outletId)],
            'notes' => 'nullable|string',
            'create_user_account' => 'nullable|boolean',
            'email' => 'nullable|required_if:create_user_account,1|email|unique:users,email',
            'username' => 'nullable|required_if:create_user_account,1|string|unique:users,username',
            'password' => 'nullable|required_if:create_user_account,1|string|min:6',
        ]);

        $userId = null;
        if ($request->boolean('create_user_account')) {
            $user = User::create([
                'employee_id' => $request->employee_code,
                'name' => $request->name,
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'rider',
                'phone' => $request->phone,
                'outlet_id' => $outletId,
                'status' => 'active',
                'date_of_joining' => now(),
            ]);
            $userId = $user->id;
        }

        Rider::create([
            'user_id' => $userId,
            'outlet_id' => $outletId,
            'employee_code' => $request->employee_code,
            'name' => $request->name,
            'phone' => $request->phone,
            'status' => 'ACTIVE',
            'notes' => $request->notes,
            'date_of_joining' => now(),
        ]);

        return back()->with('success', "Rider '{$request->name}' created successfully.");
    }

    /**
     * Update existing rider.
     */
    public function update(Request $request, $id)
    {
        $authUser = Auth::user();
        $rider = Rider::findOrFail($id);

        if (!$authUser->isAdmin() && $rider->outlet_id != $authUser->outlet_id) {
            return back()->with('error', 'Unauthorized: Cannot modify rider of another outlet.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'status' => 'required|in:ACTIVE,INACTIVE',
            'notes' => 'nullable|string',
        ]);

        $rider->update([
            'name' => $request->name,
            'phone' => $request->phone,
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        if ($rider->user) {
            $rider->user->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'status' => strtolower($request->status) === 'active' ? 'active' : 'inactive',
            ]);
        }

        return back()->with('success', "Rider '{$rider->name}' updated successfully.");
    }

    /**
     * Toggle rider status ACTIVE/INACTIVE.
     */
    public function toggleStatus($id)
    {
        $authUser = Auth::user();
        $rider = Rider::findOrFail($id);

        if (!$authUser->isAdmin() && $rider->outlet_id != $authUser->outlet_id) {
            return back()->with('error', 'Unauthorized action for your outlet.');
        }

        $newStatus = $rider->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        $rider->update(['status' => $newStatus]);

        if ($rider->user) {
            $rider->user->update(['status' => $newStatus === 'ACTIVE' ? 'active' : 'inactive']);
        }

        return back()->with('success', "Rider status changed to {$newStatus}.");
    }
}
