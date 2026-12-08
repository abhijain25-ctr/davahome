<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\Outlet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminStaffController extends Controller
{
    /**
     * Staff Directory Listing Page (/admin/staff).
     */
    public function index(Request $request)
    {
        $roleFilter = $request->input('role', 'All');
        $outletFilter = $request->input('outlet_id', 'All');
        $statusFilter = $request->input('status', 'All');
        $search = trim($request->input('search', ''));

        $query = Staff::with('outlet')->orderBy('id', 'desc');

        if ($roleFilter !== 'All') {
            $query->where('role', $roleFilter);
        }

        if ($outletFilter !== 'All') {
            $query->where('outlet_id', $outletFilter);
        }

        if ($statusFilter !== 'All') {
            $query->where('status', strtoupper($statusFilter));
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $staffMembers = $query->paginate(15)->withQueryString();
        $outlets = Outlet::all();

        return view('admin.staff.index', compact(
            'staffMembers', 'outlets', 'roleFilter', 'outletFilter', 'statusFilter', 'search'
        ));
    }

    /**
     * Store new Staff Member & optional Login Account.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'date_of_joining' => 'required|date',
            'role' => 'required|string|max:100',
            'outlet_id' => 'required|exists:outlets,id',
            'status' => 'required|in:ACTIVE,INACTIVE',
            'create_login' => 'nullable|boolean',
            'username' => 'required_if:create_login,1|nullable|string|max:50|unique:users,username',
            'password' => 'required_if:create_login,1|nullable|string|min:6',
        ]);

        $staff = Staff::create([
            'outlet_id' => $validated['outlet_id'],
            'employee_id' => strtoupper(trim($validated['employee_id'])),
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => trim($validated['email'] ?? ''),
            'date_of_joining' => $validated['date_of_joining'],
            'role' => $validated['role'],
            'status' => $validated['status'],
        ]);

        // Optional Login Account Creation
        if (!empty($request->create_login)) {
            $userRole = strtolower($validated['role']) === 'store incharge' ? 'store_incharge' : 'pharmacist';
            User::create([
                'employee_id' => $staff->employee_id,
                'name' => $staff->name,
                'username' => trim($request->username),
                'email' => $staff->email,
                'phone' => $staff->phone,
                'password' => Hash::make($request->password),
                'role' => $userRole,
                'outlet_id' => $staff->outlet_id,
                'status' => strtolower($staff->status),
            ]);
        }

        return redirect()->route('admin.staff.index')
            ->with('success', "Staff member '{$staff->name}' ({$staff->employee_id}) added successfully!");
    }

    /**
     * Update Staff Member Details.
     */
    public function update(Request $request, $id)
    {
        $staff = Staff::findOrFail($id);

        $validated = $request->validate([
            'employee_id' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'date_of_joining' => 'required|date',
            'role' => 'required|string|max:100',
            'outlet_id' => 'required|exists:outlets,id',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        $staff->update([
            'outlet_id' => $validated['outlet_id'],
            'employee_id' => strtoupper(trim($validated['employee_id'])),
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => trim($validated['email'] ?? ''),
            'date_of_joining' => $validated['date_of_joining'],
            'role' => $validated['role'],
            'status' => $validated['status'],
        ]);

        // Update corresponding User Account if present
        $user = User::where('employee_id', $staff->employee_id)->first();
        if ($user) {
            $user->update([
                'name' => $staff->name,
                'phone' => $staff->phone,
                'email' => $staff->email,
                'outlet_id' => $staff->outlet_id,
                'status' => strtolower($staff->status),
            ]);
        }

        return redirect()->back()
            ->with('success', "Staff member '{$staff->name}' updated successfully!");
    }

    /**
     * Toggle Staff Status (ACTIVE / INACTIVE).
     */
    public function toggleStatus(Request $request, $id)
    {
        $staff = Staff::findOrFail($id);
        $newStatus = $request->input('status', $staff->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE');
        $staff->status = strtoupper($newStatus);
        $staff->save();

        // Also toggle linked user account if exists
        $user = User::where('employee_id', $staff->employee_id)->first();
        if ($user) {
            $user->status = strtolower($newStatus);
            $user->save();
        }

        $msg = $newStatus === 'ACTIVE'
            ? "Staff member '{$staff->name}' is now ACTIVE."
            : "Staff member '{$staff->name}' is now INACTIVE. Access blocked.";

        return redirect()->back()->with('success', $msg);
    }

    /**
     * API JSON Details for Modal Pre-fill.
     */
    public function showJson($id)
    {
        $staff = Staff::with('outlet')->findOrFail($id);
        $user = User::where('employee_id', $staff->employee_id)->first();

        return response()->json([
            'success' => true,
            'staff' => $staff,
            'username' => $user->username ?? '',
            'has_account' => $user !== null,
        ]);
    }
}
