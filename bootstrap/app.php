<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Auth;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\MaintenanceMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only loopback/private networks and Cloudflare may set X-Forwarded-For (real client IP behind Cloudflare,
        // no IP spoofing when the origin is hit directly). See App\Support\TrustedProxies.
        $middleware->trustProxies(at: \App\Support\TrustedProxies::all());
        $middleware->append(\App\Http\Middleware\ResolveCloudflareClientIp::class);

        // Isolated guest redirection per portal guard
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if ($request->is('admin*')) {
                return route('admin.login');
            }
            if ($request->is('agent*')) {
                return route('agent.login');
            }
            if ($request->is('referral*')) {
                return route('referral.login');
            }
            return route('home');
        });

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'maintenance' => MaintenanceMiddleware::class,
            'admin.access' => \App\Http\Middleware\AdminAccessMiddleware::class,
            'admin.permission' => \App\Http\Middleware\AdminPermissionMiddleware::class,
            'agent.access' => \App\Http\Middleware\AgentAccessMiddleware::class,
        ]);
        $middleware->web(
            replace: [
                \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class => \App\Http\Middleware\ValidateCsrfToken::class,
            ],
            append: [
                MaintenanceMiddleware::class,
                \App\Http\Middleware\CheckPlayerStatus::class,
                \App\Http\Middleware\SecurityHeaders::class,
            ]
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            if ($e instanceof \Illuminate\Session\TokenMismatchException) {
                // 1. AJAX / JSON / API Request Handling
                if ($request->expectsJson() || $request->isXmlHttpRequest() || $request->is('api/*') || $request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest' || str_contains($request->header('Accept', ''), 'json')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Your session or CSRF token has expired. Please refresh the page and try again.',
                        'csrf_token' => csrf_token(),
                    ], 419);
                }

                // 2. Regenerate CSRF Token immediately
                $request->session()->regenerateToken();

                // 3. Isolated Portal-Specific Handling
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

                // Player / General routes
                if (Auth::guard('player')->check() || Auth::check()) {
                    return redirect()->route('profile.index')
                        ->with('error', 'আপনার সেশনটি রিলোড করা হয়েছে।');
                }

                return redirect()->back()
                    ->withInput($request->except('password', 'password_confirmation', 'security_pin', '_token'))
                    ->with('error', 'আপনার সেশনটির মেয়াদ শেষ হয়েছিল। দয়া করে পুনরায় চেষ্টা করুন। (Session refreshed, please try again.)');
            }

            return $response;
        });
    })->create();
