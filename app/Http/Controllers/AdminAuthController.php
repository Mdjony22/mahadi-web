<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Admin;
use App\Models\ActivityLog;

class AdminAuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.login');
    }

    public function login(Request $request)
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $admin = Admin::where('username', $request->username)
            ->orWhere('email', $request->username)
            ->first();

        if ($admin && Auth::guard('admin')->attempt(['username' => $admin->username, 'password' => $request->password], $request->has('remember'))) {
            if (!$admin->is_active || $admin->status !== 'active') {
                Auth::guard('admin')->logout();
                return redirect()->back()->with('error', 'Your admin account is inactive or suspended.');
            }

            $request->session()->regenerate();
            $request->session()->put('admin_last_activity_at', time());

            $admin->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            ActivityLog::log('Admin Login', 'Admin user ' . $admin->username . ' logged in.', 'admin', $admin->id, $admin->name);

            return redirect()->route('admin.dashboard')->with('success', 'Welcome back, Administrator!');
        }

        return redirect()->back()->withInput()->with('error', 'Invalid admin credentials!');
    }

    public function logout(Request $request)
    {
        $admin = Auth::guard('admin')->user() ?? (Auth::check() && Auth::user() instanceof \App\Models\Admin ? Auth::user() : null);
        if ($admin) {
            try {
                ActivityLog::log('Admin Logout', 'Admin user ' . ($admin->username ?? 'admin') . ' logged out.', 'admin', $admin->id ?? null, $admin->name ?? 'Admin');
            } catch (\Throwable $e) {}
        }

        Auth::guard('admin')->logout();

        if (Auth::check() && (Auth::user() instanceof \App\Models\Admin || (Auth::user()->user_type ?? '') === 'admin')) {
            Auth::logout();
        }

        if ($request->hasSession()) {
            $request->session()->forget([
                'admin_id',
                'admin_username',
                'admin_role',
                'impersonating',
            ]);

            // Isolated logout: only rotate session if no other portal guard (player, agent, referral) is logged in
            $otherGuardsActive = Auth::guard('player')->check() || Auth::guard('agent')->check() || Auth::guard('referral')->check();
            if (!$otherGuardsActive) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            } else {
                $request->session()->regenerate();
            }
        }

        return redirect()->route('admin.login')->with('success', 'Logged out successfully.');
    }
}
