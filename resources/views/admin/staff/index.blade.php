@extends('layouts.admin')

@section('title', 'Staff Management')
@section('page_title', 'Staff & Sub-Admin Management')
@section('page_description', 'Manage administrative staff sub-accounts, assign RBAC roles, control module access privileges and status.')

@section('content')
<div x-data="{ 
    createModal: false, 
    editModal: false, 
    editForm: {
        id: null,
        name: '',
        username: '',
        phone: '',
        email: '',
        role_id: '',
        status: 'active'
    },
    openEdit(staff) {
        this.editForm = {
            id: staff.id,
            name: staff.name || '',
            username: staff.username || '',
            phone: staff.phone || '',
            email: staff.email || '',
            role_id: (staff.roles && staff.roles.length > 0) ? staff.roles[0].id : '',
            status: staff.status || 'active'
        };
        this.editModal = true;
    }
}">

    <!-- Summary Stat Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Staff Accounts</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total_staff'] ?? 0) }}</div>
                <div class="text-[11px] text-amber-500 font-bold mt-0.5">Admin & Sub-Admins</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-user-gear"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Active Staff</span>
                <div class="text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['active_staff'] ?? 0) }}</div>
                <div class="text-[11px] text-emerald-400 font-semibold mt-0.5">Enabled Credentials</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-user-check"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Super Admins</span>
                <div class="text-2xl font-black text-purple-500 mt-1">{{ number_format($stats['super_admins'] ?? 0) }}</div>
                <div class="text-[11px] text-purple-400 font-semibold mt-0.5">Full System Access</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-user-shield"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Custom Role Staff</span>
                <div class="text-2xl font-black text-blue-500 mt-1">{{ number_format($stats['custom_staff'] ?? 0) }}</div>
                <div class="text-[11px] text-blue-400 font-semibold mt-0.5">Manager, Support, etc.</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-users-gear"></i>
            </div>
        </div>
    </div>

    <!-- Header Action Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h3 class="text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-user-shield text-amber-400"></i>
                Administrative Staff Management
            </h3>
            <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Create sub-admin accounts, assign roles, and set module privileges</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" @click="createModal = true" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Create Staff Account
            </button>
        </div>
    </div>

    <!-- Filter Tabs & Search Bar -->
    <div class="flex flex-col md:flex-row items-center justify-between gap-4 bg-white dark:bg-slate-900/80 p-4 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-sm mb-6">
        <!-- Status & Role Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto w-full md:w-auto pb-2 md:pb-0">
            <a href="{{ route('admin.staff.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap {{ !request('status') && !request('role') ? 'bg-amber-400 text-slate-950 shadow-md' : 'text-gray-500 dark:text-slate-400 hover:text-white hover:bg-slate-800' }}">
                All Staff ({{ $stats['total_staff'] }})
            </a>
            <a href="{{ route('admin.staff.index', ['status' => 'active']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request('status') === 'active' ? 'bg-emerald-500 text-slate-950 shadow-md' : 'text-emerald-500 hover:bg-emerald-500/10' }}">
                Active ({{ $stats['active_staff'] }})
            </a>
            <a href="{{ route('admin.staff.index', ['status' => 'suspended']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request('status') === 'suspended' ? 'bg-rose-500 text-white shadow-md' : 'text-rose-400 hover:bg-rose-500/10' }}">
                Suspended
            </a>
            @foreach($roles as $r)
                <a href="{{ route('admin.staff.index', ['role' => $r->slug]) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request('role') === $r->slug ? 'bg-blue-500 text-white shadow-md' : 'text-blue-400 hover:bg-blue-500/10' }}">
                    {{ $r->name }}
                </a>
            @endforeach
        </div>

        <!-- Search Form -->
        <form action="{{ route('admin.staff.index') }}" method="GET" class="w-full md:w-72">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            @if(request('role'))
                <input type="hidden" name="role" value="{{ request('role') }}">
            @endif
            <div class="relative">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, username, phone..." class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl px-4 py-2 text-xs text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:outline-none focus:border-amber-400">
                <button type="submit" class="absolute right-3 top-2.5 text-gray-400 hover:text-white">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </button>
            </div>
        </form>
    </div>

    <!-- Staff List Table -->
    <div class="bg-white dark:bg-slate-900/80 rounded-2xl border border-gray-100 dark:border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-700 dark:text-slate-300">
                <thead class="bg-gray-50 dark:bg-slate-950 text-gray-500 dark:text-slate-400 uppercase font-black tracking-wider text-[10px] border-b border-gray-100 dark:border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4">Staff Member</th>
                        <th class="py-3.5 px-4">Username & Email</th>
                        <th class="py-3.5 px-4">Contact Phone</th>
                        <th class="py-3.5 px-4">Assigned Role</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Last Login</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800/60">
                    @forelse($staffMembers as $staff)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-800/30 transition">
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-amber-400/10 text-amber-500 border border-amber-400/20 flex items-center justify-center font-black text-sm">
                                    {{ strtoupper(substr($staff->name ?? $staff->username, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900 dark:text-white text-sm">{{ $staff->name }}</div>
                                    <div class="text-[10px] text-gray-400 font-mono">ID: #{{ $staff->id }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-amber-500">@ {{ $staff->username }}</div>
                            <div class="text-[11px] text-gray-400">{{ $staff->email }}</div>
                        </td>
                        <td class="py-3.5 px-4 font-mono font-medium">
                            {{ $staff->phone ?: 'N/A' }}
                        </td>
                        <td class="py-3.5 px-4">
                            @forelse($staff->roles as $role)
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold tracking-wide uppercase {{ $role->slug === 'super-admin' ? 'bg-purple-500/10 text-purple-500 border border-purple-500/20' : ($role->slug === 'admin' ? 'bg-amber-400/10 text-amber-500 border border-amber-400/20' : 'bg-blue-500/10 text-blue-500 border border-blue-500/20') }}">
                                    {{ $role->name }}
                                </span>
                            @empty
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-gray-100 dark:bg-slate-800 text-gray-400">
                                    No Role Assigned
                                </span>
                            @endforelse
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $staff->status === 'active' ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20' }}">
                                {{ $staff->status }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-[11px] text-gray-400">
                            @if($staff->last_login_at)
                                <div>{{ $staff->last_login_at->format('M d, Y h:i A') }}</div>
                                <div class="text-[10px] font-mono text-gray-500">{{ $staff->last_login_ip }}</div>
                            @else
                                <span class="italic text-gray-500">Never Logged In</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                @if($staff->id !== auth()->id() && $staff->id !== auth()->guard('admin')->id() && $staff->status === 'active')
                                    <form action="{{ route('admin.staff.login-as', $staff->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                           class="px-2.5 py-1.5 bg-purple-500/10 hover:bg-purple-500 text-purple-500 hover:text-white font-bold text-xs rounded-lg border border-purple-500/20 transition flex items-center gap-1 shadow-sm"
                                           title="Login as staff sub-account to test permissions and portal view">
                                            <i class="fa-solid fa-right-to-bracket text-[10px]"></i>
                                            <span>Login As</span>
                                        </button>
                                    </form>
                                @endif

                                <button type="button" 
                                    @click="openEdit({{ json_encode($staff) }})"
                                    class="px-2.5 py-1.5 bg-blue-500/10 hover:bg-blue-500 text-blue-500 hover:text-white font-bold text-xs rounded-lg border border-blue-500/20 transition flex items-center gap-1">
                                    <i class="fa-solid fa-pen text-[10px]"></i>
                                    <span>Edit</span>
                                </button>

                                @if($staff->id !== auth()->id())
                                    <form action="{{ route('admin.staff.toggle', $staff->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 {{ $staff->status === 'active' ? 'bg-amber-500/10 text-amber-500 hover:bg-amber-500 hover:text-slate-950 border border-amber-500/20' : 'bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500 hover:text-slate-950 border border-emerald-500/20' }} font-bold text-xs rounded-lg transition">
                                            {{ $staff->status === 'active' ? 'Suspend' : 'Activate' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.staff.destroy', $staff->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete staff account @{{ $staff->username }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white font-bold text-xs rounded-lg border border-rose-500/20 transition flex items-center gap-1">
                                            <i class="fa-solid fa-trash text-[10px]"></i>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-gray-400 dark:text-slate-500">
                            <div class="text-sm">No administrative staff accounts found.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($staffMembers->hasPages())
        <div class="p-4 border-t border-gray-100 dark:border-slate-800">
            {{ $staffMembers->links() }}
        </div>
        @endif
    </div>

    <!-- Create Staff Modal -->
    <div x-cloak x-show="createModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm overflow-y-auto">
        <div @click.away="createModal = false" class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-3xl p-6 w-full max-w-xl shadow-2xl space-y-4 my-8">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-800 pb-3">
                <h3 class="text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-plus text-amber-400"></i>
                    Create New Staff Account
                </h3>
                <button type="button" @click="createModal = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
            </div>

            <form action="{{ route('admin.staff.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Full Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. Operation Manager" class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Username <span class="text-rose-500">*</span></label>
                        <input type="text" name="username" required placeholder="e.g. manager1" class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Contact Phone <span class="text-rose-500">*</span></label>
                        <input type="text" name="phone" required placeholder="e.g. 01700000001" class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Email Address</label>
                        <input type="email" name="email" placeholder="manager@example.com" class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Login Password <span class="text-rose-500">*</span></label>
                        <input type="password" name="password" required placeholder="Minimum 6 characters" class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Assign RBAC Role <span class="text-rose-500">*</span></label>
                        <select name="role_id" required class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                            <option value="">-- Select Administrative Role --</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }} ({{ $role->slug }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Status</label>
                        <select name="status" required class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-slate-800">
                    <button type="button" @click="createModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-800 hover:bg-slate-700 text-gray-700 dark:text-slate-300 text-xs font-bold rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-black rounded-xl shadow transition">
                        Create Staff Account
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Staff Modal -->
    <div x-cloak x-show="editModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm overflow-y-auto">
        <div @click.away="editModal = false" class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-3xl p-6 w-full max-w-xl shadow-2xl space-y-4 my-8">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-800 pb-3">
                <h3 class="text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-pen text-amber-400"></i>
                    Edit Staff Account: <span class="text-amber-500 font-mono" x-text="'@' + editForm.username"></span>
                </h3>
                <button type="button" @click="editModal = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
            </div>

            <form :action="'/admin/staff/' + editForm.id + '/update'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Full Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="editForm.name" required class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Contact Phone <span class="text-rose-500">*</span></label>
                        <input type="text" name="phone" x-model="editForm.phone" required class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Email Address</label>
                        <input type="email" name="email" x-model="editForm.email" class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Assigned RBAC Role <span class="text-rose-500">*</span></label>
                        <select name="role_id" x-model="editForm.role_id" required class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                            <option value="">-- Select Role --</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }} ({{ $role->slug }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Status</label>
                        <select name="status" x-model="editForm.status" required class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Reset Password (Optional)</label>
                    <input type="password" name="password" placeholder="Leave blank to keep existing password" class="w-full bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-amber-400">
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-slate-800">
                    <button type="button" @click="editModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-800 hover:bg-slate-700 text-gray-700 dark:text-slate-300 text-xs font-bold rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-black rounded-xl shadow transition">
                        Update Staff Account
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
