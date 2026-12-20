@extends('layouts.admin')

@section('title', 'System Logs & Audit')
@section('page_title', 'System & Activity Audit Trail')
@section('page_description', 'Track administrator activity, login histories, IP address records and security logs.')

@section('content')

    <!-- Tab Filter Controls -->
    <div class="flex items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.logs.index', ['type' => 'audit']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $type === 'audit' ? 'bg-amber-400 text-slate-950 shadow' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-300' }}">
                Admin Audit Logs
            </a>
            <a href="{{ route('admin.logs.index', ['type' => 'login']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $type === 'login' ? 'bg-amber-400 text-slate-950 shadow' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-300' }}">
                User Login Logs
            </a>
        </div>

        <form method="GET" class="flex items-center gap-2">
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search action or IP..." class="bg-white dark:bg-slate-800 text-xs px-4 py-2 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl">Search</button>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-4">ID</th>
                        <th class="px-6 py-4">User / Admin</th>
                        <th class="px-6 py-4">Action / Event</th>
                        <th class="px-6 py-4">IP Address</th>
                        <th class="px-6 py-4">Date & Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-4 font-bold text-gray-500">#{{ $log->id }}</td>
                            <td class="px-6 py-4 font-bold text-gray-900 dark:text-white">
                                {{ $log->admin->name ?? ($log->user->username ?? 'System User') }}
                            </td>
                            <td class="px-6 py-4 font-mono text-amber-500 font-semibold">
                                {{ $log->action ?? 'USER_LOGIN' }}
                            </td>
                            <td class="px-6 py-4 text-gray-500 dark:text-slate-400">{{ $log->ip_address }}</td>
                            <td class="px-6 py-4 text-gray-400 font-medium">{{ $log->created_at->format('Y-m-d H:i:s') }} ({{ $log->created_at->diffForHumans() }})</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-400 text-xs">No log history recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700">
            {{ $logs->links() }}
        </div>
    </div>

@endsection
