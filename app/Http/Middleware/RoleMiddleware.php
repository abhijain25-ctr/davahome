<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user() ?? Auth::user() ?? Auth::guard('web')->user() ?? Auth::guard('admin')->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->status !== 'active') {
            Auth::guard($guard)->logout();
            return redirect()->route('login')->withErrors([
                'login' => 'Your account has been deactivated. Please contact administrator.',
            ]);
        }

        if (! empty($roles) && ! in_array(strtolower($user->role), array_map('strtolower', $roles))) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized action for your role.'], 403);
            }
            
            $targetRoute = $user->isAdmin() ? 'admin.dashboard' : 'dashboard';
            return redirect()->route($targetRoute)->with('error', 'Access Denied: Your role (' . ucfirst($user->role) . ') does not have permission to access that module.');
        }

        return $next($request);
    }
}
