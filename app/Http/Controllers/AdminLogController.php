<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\UserLoginLog;
use Illuminate\Http\Request;

class AdminLogController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->get('type', 'audit');

        if ($type === 'login') {
            $query = UserLoginLog::with('user');
            if ($request->filled('search')) {
                $search = trim($request->search);
                $query->whereHas('user', function($q) use ($search) {
                    $q->where('username', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%");
                })->orWhere('ip_address', 'like', "%{$search}%");
            }
            $logs = $query->latest()->paginate(20);
        } else {
            $query = AdminAuditLog::with('admin');
            if ($request->filled('search')) {
                $search = trim($request->search);
                $query->where('action', 'like', "%{$search}%")
                      ->orWhere('ip_address', 'like', "%{$search}%");
            }
            $logs = $query->latest()->paginate(20);
        }

        return view('admin.logs.index', compact('logs', 'type'));
    }
}
