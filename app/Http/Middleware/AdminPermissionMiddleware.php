<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminPermissionMiddleware
{
    /**
     * Handle an incoming request and check module permission for administrative users.
     *
     * @param Request $request
     * @param Closure $next
     * @param string $permission
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = Auth::guard('admin')->user() ?? Auth::user();

        if (!$user) {
            return redirect()->route('admin.login')->with('error', 'Please login to access the admin portal.');
        }

        if (method_exists($user, 'hasPermission') && !$user->hasPermission($permission)) {
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access Denied: You do not have permission for this module.',
                ], 403);
            }

            return redirect()->route('admin.dashboard')->with('error', 'Access Denied: You do not have permission to access the requested module (' . $permission . ').');
        }

        return $next($request);
    }
}
