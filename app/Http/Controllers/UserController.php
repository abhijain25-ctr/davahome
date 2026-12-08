<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::latest()->get();
        return view('modules.users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,pharmacist',
            'phone' => 'nullable|string|max:50',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['status'] = 'active';
        $user = User::create($validated);

        log_activity('User Management', 'Create User', "Created new staff user account {$user->name} ({$user->username}) with role {$user->role_badge}.");

        return redirect()->route('users.index')->with('success', "User '{$user->name}' created successfully!");
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);
        
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot deactivate your own active session!');
        }

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);

        log_activity('User Management', 'Status Toggle', "Updated status of user {$user->username} to {$newStatus}.");

        return redirect()->route('users.index')->with('success', "User status updated to {$newStatus}.");
    }
}
