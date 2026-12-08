<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;

class LoginController extends Controller
{
    /**
     * Show the split-screen login form.
     */
    public function showLoginForm()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        if (Auth::guard('web')->check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Handle authentication request.
     */
    public function login(Request $request)
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Please enter your username or email address.',
            'password.required' => 'Please enter your password.',
        ]);

        $loginInput = $request->input('login');
        $field = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credentials = [
            $field => $loginInput,
            'password' => $request->input('password'),
        ];

        // Find target user to determine intended role & guard BEFORE authenticating
        $targetUser = \App\Models\User::where($field, $loginInput)->first();

        if ($targetUser && $targetUser->isAdmin()) {
            $guardName = 'admin';
            $cookieName = 'davahome_admin_session';
            $targetRoute = 'admin.dashboard';
        } else {
            $guardName = 'web';
            $cookieName = 'davahome_session';
            $targetRoute = 'dashboard';
        }

        // Configure session cookie & active guard dynamically for this login
        Config::set('session.cookie', $cookieName);
        Config::set('auth.defaults.guard', $guardName);
        $request->session()->setName($cookieName);

        if (Auth::guard($guardName)->attempt($credentials)) {
            $user = Auth::guard($guardName)->user();

            if ($user->status !== 'active') {
                Auth::guard($guardName)->logout();
                return back()->withErrors([
                    'login' => 'Your account is currently disabled. Please contact the administrator.',
                ])->withInput($request->only('login'));
            }

            // INACTIVE OUTLET BLOCK FOR PHARMACIST LOGIN ISOLATION
            if (!$user->isAdmin() && $user->outlet && $user->outlet->status !== 'Active') {
                Auth::guard($guardName)->logout();
                return back()->withErrors([
                    'login' => "Your assigned outlet ({$user->outlet->store_name} - {$user->outlet->store_code}) is currently INACTIVE. Please contact Administrator.",
                ])->withInput($request->only('login'));
            }

            $request->session()->regenerate();

            return redirect()->route($targetRoute);
        }

        return back()->withErrors([
            'login' => 'Invalid username or password.',
        ])->withInput($request->only('login'));
    }

    /**
     * Handle user logout.
     */
    public function logout(Request $request)
    {
        if ($request->is('admin*') || Auth::guard('admin')->check()) {
            Auth::guard('admin')->logout();
        } else {
            Auth::guard('web')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'Logged out successfully.');
    }
}
