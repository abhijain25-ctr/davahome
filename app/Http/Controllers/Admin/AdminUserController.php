<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Outlet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    /**
     * Users & Roles Listing Page (/admin/users).
     */
    public function index(Request $request)
    {
        $roleFilter = $request->input('role', 'All');
        $outletFilter = $request->input('outlet_id', 'All');
        $statusFilter = $request->input('status', 'All');
        $search = trim($request->input('search', ''));

        $query = User::with('outlet')->latest();

        if ($roleFilter !== 'All') {
            $query->where('role', $roleFilter);
        }

        if ($outletFilter !== 'All') {
            $query->where('outlet_id', $outletFilter);
        }

        if ($statusFilter !== 'All') {
            $query->where('status', strtolower($statusFilter));
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();
        $outlets = Outlet::all();

        return view('admin.users.index', compact(
            'users', 'outlets', 'roleFilter', 'outletFilter', 'statusFilter', 'search'
        ));
    }

    /**
     * Store new User Account.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:6',
            'role' => 'required|in:store_incharge,pharmacist,admin',
            'outlet_id' => 'required_unless:role,admin|nullable|exists:outlets,id',
            'date_of_joining' => 'nullable|date',
            'status' => 'required|in:active,inactive',
        ]);

        if (empty($validated['employee_id'])) {
            $count = User::count() + 1;
            $validated['employee_id'] = 'EMP-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        }

        $validated['password'] = Hash::make($validated['password']);
        $user = User::create($validated);

        return redirect()->route('admin.users.index')
            ->with('success', "User account '{$user->name}' ({$user->username}) created successfully!");
    }

    /**
     * Update User Account.
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'employee_id' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:store_incharge,pharmacist,admin',
            'outlet_id' => 'required_unless:role,admin|nullable|exists:outlets,id',
            'date_of_joining' => 'nullable|date',
            'status' => 'required|in:active,inactive',
        ]);

        // LAST ADMIN PROTECTION: Prevent demoting or deactivating the last active admin
        if ($user->role === 'admin' && ($validated['role'] !== 'admin' || $validated['status'] === 'inactive')) {
            $otherActiveAdmins = User::where('role', 'admin')
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->count();
            if ($otherActiveAdmins === 0) {
                return redirect()->back()
                    ->with('error', 'Cannot deactivate or demote the last remaining active admin account in the system!');
            }
        }

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($request->password);
        }

        $user->update($validated);

        return redirect()->back()
            ->with('success', "User account '{$user->name}' updated successfully!");
    }

    /**
     * Secure Password Reset.
     */
    public function resetPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->back()
            ->with('success', "Password for user '{$user->name}' reset successfully!");
    }

    /**
     * Toggle User Account Status (ACTIVE / INACTIVE).
     */
    public function toggleStatus(Request $request, $id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'You cannot deactivate your own active admin account!');
        }

        $newStatus = $request->input('status', $user->status === 'active' ? 'inactive' : 'active');

        // LAST ADMIN PROTECTION: Prevent deactivating the last active admin
        if ($user->role === 'admin' && $user->status === 'active' && strtolower($newStatus) === 'inactive') {
            $otherActiveAdmins = User::where('role', 'admin')
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->count();
            if ($otherActiveAdmins === 0) {
                return redirect()->back()
                    ->with('error', 'Cannot deactivate the last remaining active admin account in the system!');
            }
        }

        $user->status = strtolower($newStatus);
        $user->save();

        $msg = $newStatus === 'active' 
            ? "User '{$user->name}' account is now ACTIVE." 
            : "User '{$user->name}' account is now INACTIVE. Access blocked.";

        return redirect()->back()->with('success', $msg);
    }

    /**
     * API JSON Details for Modal Pre-fill.
     */
    public function showJson($id)
    {
        $user = User::with('outlet')->findOrFail($id);
        return response()->json([
            'success' => true,
            'user' => $user,
        ]);
    }
}
