<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Player;

class CheckPlayerStatus
{
    /**
     * Handle an incoming request and ensure suspended/banned players cannot perform actions or hold active sessions.
     *
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // 1. Skip check for admin and agent portals
        if ($request->is('admin*') || $request->is('agent*')) {
            return $next($request);
        }

        // 2. Skip check if request is authenticated as an admin or agent
        if (Auth::guard('admin')->check() || Auth::guard('agent')->check()) {
            return $next($request);
        }

        // 3. Resolve authenticated player
        $player = Auth::guard('player')->user() ?? Auth::user();

        if ($player) {
            $isPlayerSuspended = (($player->status ?? 'active') !== 'active' || !($player->is_active ?? true));

            if ($isPlayerSuspended) {
                Auth::guard('player')->logout();
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $msg = 'Your player account has been suspended or blocked by administrator. Please contact support.';

                if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $msg,
                        'code' => 'ACCOUNT_SUSPENDED',
                    ], 403);
                }

                return redirect()->route('home')->with('error', $msg);
            }
        }

        return $next($request);
    }
}
