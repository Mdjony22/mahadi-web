<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as BaseValidateCsrfToken;
use Illuminate\Session\TokenMismatchException;
use Closure;
use Illuminate\Support\Facades\Auth;

class ValidateCsrfToken extends BaseValidateCsrfToken
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Server-to-server game provider callbacks only (authenticated by callback token / encrypted payload).
        // All browser-facing routes, including /api/player/*, require the X-CSRF-TOKEN header.
        'api/game/callback',
        'game/callback',
        'notify',
        // MHPay webhook (server-to-server, HMAC signature verified)
        'api/payment/mhpay/webhook',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     *
     * @throws \Illuminate\Session\TokenMismatchException
     */
    public function handle($request, Closure $next)
    {
        try {
            return parent::handle($request, $next);
        } catch (TokenMismatchException $e) {
            // 1. AJAX / JSON / API Requests
            if ($request->expectsJson() || $request->isXmlHttpRequest() || $request->is('api/*') || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your session or CSRF token has expired. Please refresh the page and try again.',
                    'csrf_token' => csrf_token(),
                ], 419);
            }

            // 2. Regenerate CSRF token so next form display has a fresh, valid token
            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            // 3. Isolated Portal-Specific Handling (Never bleed sessions across portals)
            if ($request->is('admin*')) {
                if (Auth::guard('admin')->check()) {
                    return redirect()->route('admin.dashboard');
                }
                return redirect()->route('admin.login')
                    ->withInput($request->except('password', 'password_confirmation', '_token'))
                    ->with('error', 'আপনার সেশনটি রিলোড করা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।');
            }

            if ($request->is('agent*')) {
                if (Auth::guard('agent')->check()) {
                    return redirect()->route('agent.dashboard');
                }
                return redirect()->route('agent.login')
                    ->withInput($request->except('password', 'password_confirmation', '_token'))
                    ->with('error', 'আপনার সেশনটি রিলোড করা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।');
            }

            // 4. Default Player / Web Route Handling
            if (Auth::guard('player')->check() || Auth::check()) {
                return redirect()->route('profile.index')
                    ->with('error', 'আপনার সেশনটি রিলোড করা হয়েছে।');
            }

            return redirect()->back()
                ->withInput($request->except('password', 'password_confirmation', 'security_pin', '_token'))
                ->with('error', \App\Support\PlayerLang::pick('আপনার সেশনটির মেয়াদ শেষ হয়েছিল। দয়া করে পুনরায় চেষ্টা করুন।', 'Your session expired. Please try again.'));
        }
    }
}
