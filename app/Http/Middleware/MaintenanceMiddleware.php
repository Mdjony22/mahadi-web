<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;

class MaintenanceMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $maintenanceMode = Setting::get('maintenance_mode', '0');

        if ($maintenanceMode === '1') {
            // Allow admin to access
            if (Auth::guard('admin')->check() || (Auth::check() && method_exists(Auth::user(), 'isAdmin') && Auth::user()->isAdmin())) {
                return $next($request);
            }

            if ($request->is('admin*') || $request->is('agent*') || $request->is('affiliate*') || $request->is('api/game/callback') || $request->is('game/callback') || $request->is('notify') || $request->is('api/*')) {
                return $next($request);
            }

            return response()->view('errors.maintenance', [], 503);
        }

        return $next($request);
    }
}
