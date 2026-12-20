<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\PlayerAgentRequest;
use App\Models\ActivityLog;

class AdminMonitoringController extends Controller
{
    /**
     * Admin Monitoring: Player to Agent Requests
     */
    public function playerAgentRequests(Request $request)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();

        $query = PlayerAgentRequest::with(['player', 'agent'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhere('account_number', 'like', "%{$search}%")
                  ->orWhereHas('player', function($pq) use ($search) {
                      $pq->where('username', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  })
                  ->orWhereHas('agent', function($aq) use ($search) {
                      $aq->where('username', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('date')) {
            $startDate = \Carbon\Carbon::parse($request->date . ' 00:00:00', 'Asia/Dhaka');
            $endDate = \Carbon\Carbon::parse($request->date . ' 23:59:59', 'Asia/Dhaka');
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        $stats = [
            'total' => PlayerAgentRequest::count(),
            'total_amount' => PlayerAgentRequest::sum('amount'),
            'pending' => PlayerAgentRequest::where('status', 'pending')->count(),
            'received' => PlayerAgentRequest::where('status', 'received')->count(),
            'approved' => PlayerAgentRequest::where('status', 'approved')->count(),
            'rejected' => PlayerAgentRequest::where('status', 'rejected')->count(),
        ];

        $requests = $query->paginate(20)->withQueryString();

        return view('admin.player_agent_requests', compact('admin', 'requests', 'stats'));
    }

    /**
     * Admin Monitoring: Activity Logs
     */
    public function activityLogs(Request $request)
    {
        $admin = Auth::guard('admin')->user() ?? Auth::user();

        $query = ActivityLog::latest();

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('user_type')) {
            $query->where('user_type', $request->user_type);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date')) {
            $startDate = \Carbon\Carbon::parse($request->date . ' 00:00:00', 'Asia/Dhaka');
            $endDate = \Carbon\Carbon::parse($request->date . ' 23:59:59', 'Asia/Dhaka');
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        $stats = [
            'total' => ActivityLog::count(),
            'today' => ActivityLog::whereBetween('created_at', \App\Helpers\DateHelper::getBdTodayRange())->count(),
            'admin' => ActivityLog::where('user_type', 'admin')->count(),
            'agent' => ActivityLog::where('user_type', 'agent')->count(),
            'player' => ActivityLog::where('user_type', 'player')->count(),
        ];

        $logs = $query->paginate(25)->withQueryString();

        return view('admin.activity_logs', compact('admin', 'logs', 'stats'));
    }
}
