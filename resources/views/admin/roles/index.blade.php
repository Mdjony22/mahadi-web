@extends('layouts.admin')

@section('title', 'Role & Permission RBAC')
@section('page_title', 'Role-Based Access Control (RBAC)')
@section('page_description', 'Manage administrative roles, assign dynamic module permissions and delegation access levels.')

@section('content')
<div x-data="{ createRoleModal: false }">

    <!-- Summary Stat Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Total Defined Roles</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total_roles'] ?? 0) }}</div>
                <div class="text-[11px] text-amber-500 font-bold mt-0.5">Admin Security Levels</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-user-shield"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Module Permissions</span>
                <div class="text-2xl font-black text-blue-500 mt-1">{{ number_format($stats['total_permissions'] ?? 0) }}</div>
                <div class="text-[11px] text-blue-400 font-semibold mt-0.5">Granular Privilege Tokens</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-key"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">Custom Delegated Roles</span>
                <div class="text-2xl font-black text-purple-500 mt-1">{{ number_format($stats['custom_roles'] ?? 0) }}</div>
                <div class="text-[11px] text-purple-400 font-semibold mt-0.5">Excludes Super Admin</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-users-gear"></i>
            </div>
        </div>
    </div>

    <!-- Header Action Bar -->
    <div class="flex items-center justify-between gap-4 mb-6">
        <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Active System Roles</h3>
            <p class="text-xs text-gray-500">Configured administrative authorization levels and privileges</p>
        </div>
        <button @click="createRoleModal = true" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Create New Role
        </button>
    </div>

    <!-- Roles Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        @foreach($roles as $role)
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 border border-gray-100 dark:border-slate-700/60 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="px-3 py-1 bg-amber-400/10 text-amber-500 font-bold text-xs rounded-lg border border-amber-400/20">
                            {{ $role->slug }}
                        </span>
                        <span class="text-xs text-gray-400 font-medium">{{ $role->permissions->count() }} Permissions</span>
                    </div>
                    <h4 class="text-lg font-black text-gray-900 dark:text-white mb-1">{{ $role->name }}</h4>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mb-4">{{ $role->description ?? 'No description provided.' }}</p>

                    <div class="flex flex-wrap gap-1.5 mb-4">
                        @forelse($role->permissions as $perm)
                            <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-700 text-gray-700 dark:text-gray-300 text-[10px] font-semibold rounded">
                                {{ $perm->name }}
                            </span>
                        @empty
                            <span class="text-[11px] text-gray-400 italic">Full System Access (Super Admin)</span>
                        @endforelse
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 dark:border-slate-700 flex items-center justify-between gap-2">
                    <button @click="$dispatch('open-edit-role-{{ $role->id }}')" class="px-3 py-1.5 bg-blue-500/10 text-blue-500 hover:bg-blue-500/20 text-xs font-bold rounded-lg transition">
                        Edit Role & Permissions
                    </button>

                    @if($role->slug !== 'super-admin')
                        <form action="{{ route('admin.roles.destroy', $role->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this role?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 bg-rose-500/10 text-rose-500 hover:bg-rose-500/20 text-xs font-bold rounded-lg transition">Delete</button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- Edit Role Modal -->
            <div x-data="{ open: false }" @open-edit-role-{{ $role->id }}.window="open = true" x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
                <div @click.away="open = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-xl w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl overflow-y-auto max-h-[90vh]">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3 mb-4">
                        <h3 class="text-lg font-black text-gray-900 dark:text-white">Edit Role: {{ $role->name }}</h3>
                        <button @click="open = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
                    </div>

                    <form action="{{ route('admin.roles.update', $role->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Role Title</label>
                            <input type="text" name="name" value="{{ $role->name }}" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Description</label>
                            <input type="text" name="description" value="{{ $role->description }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-2">Assigned Module Permissions</label>
                            <div class="space-y-3 bg-gray-50 dark:bg-slate-900 p-4 rounded-xl border border-gray-200 dark:border-slate-700">
                                @php $rolePermIds = $role->permissions->pluck('id')->toArray(); @endphp
                                @foreach($permissions as $module => $modulePermissions)
                                    <div>
                                        <div class="text-[11px] font-bold text-amber-500 uppercase tracking-wider mb-1.5">{{ $module }}</div>
                                        <div class="grid grid-cols-2 gap-2">
                                            @foreach($modulePermissions as $perm)
                                                <label class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                                                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" {{ in_array($perm->id, $rolePermIds) ? 'checked' : '' }} class="rounded text-amber-500 focus:ring-amber-400">
                                                    <span>{{ $perm->name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-slate-700">
                            <button type="button" @click="open = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                            <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Update Role</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Create Role Modal -->
    <div x-show="createRoleModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="createRoleModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-xl w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl overflow-y-auto max-h-[90vh]">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3 mb-4">
                <h3 class="text-lg font-black text-gray-900 dark:text-white">Create Administrative Role</h3>
                <button @click="createRoleModal = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
            </div>

            <form action="{{ route('admin.roles.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Role Title</label>
                    <input type="text" name="name" required placeholder="Finance Manager" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Description</label>
                    <input type="text" name="description" placeholder="Manages deposit approvals and user balance adjustments" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-2">Module Permissions</label>
                    <div class="space-y-3 bg-gray-50 dark:bg-slate-900 p-4 rounded-xl border border-gray-200 dark:border-slate-700">
                        @foreach($permissions as $module => $modulePermissions)
                            <div>
                                <div class="text-[11px] font-bold text-amber-500 uppercase tracking-wider mb-1.5">{{ $module }}</div>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach($modulePermissions as $perm)
                                        <label class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="rounded text-amber-500 focus:ring-amber-400">
                                            <span>{{ $perm->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="createRoleModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Create Role</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
