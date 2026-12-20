<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgentAccessMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // 1. Dedicated Agent Guard Check
        if (Auth::guard('agent')->check()) {
            $agent = Auth::guard('agent')->user();
            if (($agent->status ?? 'active') === 'active' && ($agent->is_active ?? true)) {
                return $next($request);
            }
            Auth::guard('agent')->logout();
            return redirect()->route('agent.login')->with('error', 'Your agent account is inactive or suspended.');
        }

        // Unauthorized: strictly redirect to Agent Login page
        return redirect()->route('agent.login')->with('error', 'Please login with agent credentials.');
    }
}
