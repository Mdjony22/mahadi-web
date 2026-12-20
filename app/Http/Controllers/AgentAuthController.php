<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Agent;
use App\Models\ActivityLog;

class AgentAuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('agent')->check()) {
            return redirect()->route('agent.dashboard');
        }
        return view('agent.login');
    }

    public function login(Request $request)
    {
        if (Auth::guard('agent')->check()) {
            return redirect()->route('agent.dashboard');
        }

        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $agent = Agent::where('username', $request->username)
            ->orWhere('phone', $request->username)
            ->orWhere('code', $request->username)
            ->orWhere('email', $request->username)
            ->first();

        if ($agent && Auth::guard('agent')->attempt(['username' => $agent->username, 'password' => $request->password], $request->has('remember'))) {
            if (!$agent->is_active || $agent->status !== 'active') {
                Auth::guard('agent')->logout();
                return redirect()->back()->with('error', 'Your agent account is inactive or suspended.');
            }

            $request->session()->regenerate();

            $agent->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            ActivityLog::log('Agent Login', 'Agent ' . $agent->username . ' (' . $agent->code . ') logged in.', 'agent', $agent->id, $agent->name);

            $userAgent = $request->header('User-Agent', '');
            $isMobile = preg_match('/(android|iphone|ipad|ipod|mobile|blackberry|iemobile|opera mini)/i', $userAgent);

            if ($isMobile) {
                return redirect()->route('agent.home')->with('success', 'Welcome back, Agent!');
            }

            return redirect()->route('agent.dashboard')->with('success', 'Welcome back, Agent!');
        }

        return redirect()->back()->withInput()->with('error', 'Invalid agent username/code or password!');
    }

    public function logout(Request $request)
    {
        $agent = Auth::guard('agent')->user();
        if ($agent) {
            ActivityLog::log('Agent Logout', 'Agent ' . $agent->username . ' logged out.', 'agent', $agent->id, $agent->name);
        }
        Auth::guard('agent')->logout();

        if ($request->hasSession()) {
            $request->session()->forget([
                'agent_id',
                'agent_code',
                'agent_username',
            ]);

            // Isolated logout: only rotate session if no other portal guard (admin, player, referral) is logged in
            $otherGuardsActive = Auth::guard('admin')->check() || Auth::guard('player')->check() || Auth::guard('referral')->check();
            if (!$otherGuardsActive) {
                $request->session()->regenerate();
            }
        }

        return redirect()->route('agent.login')->with('success', 'Logged out successfully.');
    }
}
