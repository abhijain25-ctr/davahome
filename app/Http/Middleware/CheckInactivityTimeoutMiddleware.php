<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckInactivityTimeoutMiddleware
{
    /**
     * Handle an incoming request for inactivity timeout verification.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin')->check() ? 'admin' : (Auth::guard('web')->check() ? 'web' : null);

        if ($guard) {
            $timeoutMinutes = (int) Setting::get('session_timeout_minutes', 15);
            $maxIdleTimeSeconds = max(60, $timeoutMinutes * 60);

            $lastActivity = session('last_activity_timestamp');

            if ($lastActivity && (time() - $lastActivity > $maxIdleTimeSeconds)) {
                Auth::guard($guard)->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson() || $request->ajax() || $request->is('api/*') || $request->is('billing/api/*')) {
                    return response()->json([
                        'error' => 'Unauthenticated',
                        'message' => 'Your session expired due to inactivity. Please sign in again.'
                    ], 401);
                }

                return redirect()->route('login')
                    ->with('info', 'Your session expired due to inactivity. Please sign in again.');
            }

            // Exclude passive keep-alive or background AJAX polling from resetting server last activity
            if (!$request->routeIs('session.keepalive')) {
                session(['last_activity_timestamp' => time()]);
            }
        }

        return $next($request);
    }
}
