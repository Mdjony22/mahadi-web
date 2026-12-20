<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAccessMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // 1. Dedicated Admin Guard Check
        $admin = Auth::guard('admin')->user();
        if (!$admin && Auth::check() && Auth::user() instanceof \App\Models\Admin) {
            $admin = Auth::user();
        }

        if ($admin) {
            if (($admin->status ?? 'active') === 'active' && ($admin->is_active ?? true)) {
                // Idle timeout for the admin panel (default 60 minutes, ADMIN_IDLE_TIMEOUT_MINUTES=0 disables)
                $idleMinutes = (int) config('session.admin_idle_timeout', 60);
                if ($idleMinutes > 0 && $request->hasSession()) {
                    $last = (int) $request->session()->get('admin_last_activity_at', 0);
                    if ($last > 0 && (time() - $last) > $idleMinutes * 60) {
                        Auth::guard('admin')->logout();
                        $request->session()->forget('admin_last_activity_at');
                        return redirect()->route('admin.login')->with('error', 'Session expired due to inactivity. Please log in again.');
                    }
                    $request->session()->put('admin_last_activity_at', time());
                }

                return $next($request);
            }
            Auth::guard('admin')->logout();
            return redirect()->route('admin.login')->with('error', 'Your admin account is inactive or suspended.');
        }

        // Unauthorized: strictly redirect to Admin Login page
        return redirect()->route('admin.login')->with('error', 'Please login with administrator credentials.');
    }
}
