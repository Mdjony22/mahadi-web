<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            return redirect()->route('home')->with('error', 'Please login to access this section.');
        }

        $user = Auth::user();

        if ($user->status !== 'active' || !$user->is_active) {
            Auth::logout();
            return redirect()->route('home')->with('error', 'Your account has been suspended or blocked.');
        }

        if (!in_array($user->user_type, $roles)) {
            return redirect()->route('home')->with('error', 'Unauthorized access.');
        }

        return $next($request);
    }
}
