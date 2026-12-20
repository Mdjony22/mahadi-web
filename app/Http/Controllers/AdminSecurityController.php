<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Player;
use App\Models\User;
use App\Models\AgentSecuritySignal;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminSecurityController extends Controller
{
    public function index(Request $request)
    {
        $query = AgentSecuritySignal::with(['agent', 'player', 'user'])->latest();

        if ($request->filled('signal_type')) {
            $query->where('signal_type', $request->signal_type);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('signal_type', 'like', "%{$search}%")
                  ->orWhere('details', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('device_fingerprint', 'like', "%{$search}%")
                  ->orWhereHas('agent', function($aq) use ($search) {
                      $aq->where('username', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                  })
                  ->orWhereHas('player', function($pq) use ($search) {
                      $pq->where('username', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                  });
            });
        }

        $signals = $query->paginate(15)->withQueryString();

        // Metric summaries
        $totalSignalsCount = AgentSecuritySignal::count();
        $criticalSignalsCount = AgentSecuritySignal::where('severity', 'critical')->orWhere('risk_score', '>=', 40)->count();
        $flaggedAgentsCount = Agent::where('is_flagged', true)->orWhere('risk_score', '>=', 30)->count();
        $flaggedPlayersCount = Player::where('is_flagged', true)->orWhere('risk_score', '>=', 30)->count();

        $flaggedAgents = Agent::where('is_flagged', true)->orWhere('risk_score', '>=', 20)->latest()->take(10)->get();
        $flaggedPlayers = Player::where('is_flagged', true)->orWhere('risk_score', '>=', 20)->latest()->take(10)->get();

        return view('admin.security', compact(
            'signals',
            'totalSignalsCount',
            'criticalSignalsCount',
            'flaggedAgentsCount',
            'flaggedPlayersCount',
            'flaggedAgents',
            'flaggedPlayers'
        ));
    }

    public function updateSignalStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:flagged,investigating,resolved,whitelisted',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $signal = AgentSecuritySignal::findOrFail($id);
        $signal->update([
            'status' => $request->status,
            'admin_notes' => $request->admin_notes ?? $signal->admin_notes,
        ]);

        ActivityLog::log(
            'Security Signal Status Updated',
            "Signal #{$signal->id} ({$signal->signal_type}) status updated to {$request->status} by Admin.",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Security signal status updated to {$request->status}.");
    }

    public function toggleAgentFlag(Request $request, $id)
    {
        $agent = Agent::findOrFail($id);
        $agent->is_flagged = !$agent->is_flagged;
        if (!$agent->is_flagged) {
            $agent->risk_score = 0;
        }
        $agent->save();

        ActivityLog::log(
            'Agent Risk Flag Toggled',
            "Agent {$agent->username} risk flag set to " . ($agent->is_flagged ? 'FLAGGED' : 'CLEARED'),
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Agent {$agent->username} risk status updated.");
    }

    public function togglePlayerFlag(Request $request, $id)
    {
        $player = Player::findOrFail($id);
        $player->is_flagged = !$player->is_flagged;
        if (!$player->is_flagged) {
            $player->risk_score = 0;
        }
        $player->save();

        ActivityLog::log(
            'Player Risk Flag Toggled',
            "Player {$player->username} risk flag set to " . ($player->is_flagged ? 'FLAGGED' : 'CLEARED'),
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Player {$player->username} risk status updated.");
    }
}
