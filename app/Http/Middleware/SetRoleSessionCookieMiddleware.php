<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

class SetRoleSessionCookieMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Determine whether request is targeting an Admin module/route
        if (
            $request->is('admin*') ||
            $request->is('purchase*') ||
            $request->is('inventory*') ||
            $request->is('reports/sales*') ||
            $request->is('billing/*/admin-edit') ||
            $request->is('masters/products*') ||
            $request->is('masters/companies*') ||
            $request->is('masters/suppliers*') ||
            $request->is('users*') ||
            $request->is('settings*')
        ) {
            Config::set('session.cookie', 'davahome_admin_session');
            Config::set('auth.defaults.guard', 'admin');
        } else {
            Config::set('session.cookie', 'davahome_session');
            Config::set('auth.defaults.guard', 'web');
        }

        return $next($request);
    }
}
