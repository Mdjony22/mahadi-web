@extends('layouts.admin')

@section('title', 'User & Account Management')
@section('page_title', 'User & Account Management')
@section('page_description', 'Full user list, Edit/Update account details, wallet balance adjustments, KYC verification toggles, and ban controls.')

@section('content')
<div x-data="{ createUserModal: false, editUserModal: false, walletModal: false, selectedUser: {} }">

    <!-- Top Action Bar & Filter Controls -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search username, phone, email..." class="bg-white dark:bg-slate-800 text-xs px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            
            <select name="role" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs px-3 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white">
                <option value="">All Roles</option>
                <option value="player" {{ request('role') === 'player' ? 'selected' : '' }}>Player</option>
                <option value="agent" {{ request('role') === 'agent' ? 'selected' : '' }}>Agent</option>
                <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
            </select>

            <select name="kyc" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs px-3 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white">
                <option value="">All KYC</option>
                <option value="verified" {{ request('kyc') === 'verified' ? 'selected' : '' }}>Verified</option>
                <option value="unverified" {{ request('kyc') === 'unverified' ? 'selected' : '' }}>Unverified</option>
            </select>

            <select name="phone_verified" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs px-3 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white">
                <option value="">All Numbers</option>
                <option value="verified" {{ request('phone_verified') === 'verified' ? 'selected' : '' }}>Number Verified</option>
                <option value="unverified" {{ request('phone_verified') === 'unverified' ? 'selected' : '' }}>Number Unverified</option>
            </select>

            <button type="submit" class="px-4 py-2.5 bg-slate-800 dark:bg-slate-700 text-white text-xs font-bold rounded-xl hover:bg-slate-700">Filter</button>
        </form>

        <button @click="createUserModal = true" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Create New Account
        </button>
    </div>

    <!-- Users Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-4">User Details</th>
                        <th class="px-6 py-4">Role</th>
                        <th class="px-6 py-4">Wallet Balance</th>
                        <th class="px-6 py-4">KYC Status</th>
                        <th class="px-6 py-4">Number Verify</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($users as $u)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $u->name }}</div>
                                <div class="text-[11px] text-amber-500 font-mono flex items-center gap-1.5 flex-wrap">
                                    <span>@ {{ $u->username }} • {{ $u->phone }}</span>
                                    @if($u->isPhoneVerified())
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20" title="Verified at {{ $u->phone_verified_at ? $u->phone_verified_at->format('d M Y, h:i A') : 'Verified' }}">
                                            <i class="fa-solid fa-check-double text-[8px]"></i> Verified
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-500/10 text-rose-500 border border-rose-500/20" title="Phone number unverified">
                                            Unverified
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-gray-400 font-mono">{{ $u->email }}</div>
                                @if($u->skip_turnover)
                                    <div class="mt-1"><span class="px-2 py-0.5 bg-purple-500/10 text-purple-600 dark:text-purple-400 font-bold rounded text-[10px] border border-purple-500/20">Turnover Rules: OFF</span></div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-700 text-gray-800 dark:text-gray-200 font-bold rounded-lg text-[10px] uppercase">
                                    {{ $u->user_type ?: 'player' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-emerald-500">৳ {{ number_format($u->wallet->balance ?? 0, 2) }}</div>
                                <div class="text-[10px] text-gray-400">Bonus: ৳ {{ number_format($u->wallet->bonus_balance ?? 0, 2) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <form action="{{ route('admin.users.toggle-kyc', $u->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $u->kyc_status === 'verified' ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-500 border border-amber-500/20' }}">
                                        {{ $u->kyc_status === 'verified' ? 'Verified' : 'Unverified' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4">
                                <form action="{{ route('admin.users.toggle-phone-verify', $u->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" 
                                            title="{{ $u->isPhoneVerified() ? 'Click to mark Number as Unverified' : 'Click to mark Number as Verified' }}"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider transition {{ $u->isPhoneVerified() ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 hover:bg-emerald-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20 hover:bg-rose-500/20' }}">
                                        <i class="fa-solid {{ $u->isPhoneVerified() ? 'fa-circle-check text-emerald-500' : 'fa-circle-xmark text-rose-500' }}"></i>
                                        <span>{{ $u->isPhoneVerified() ? 'Verified' : 'Unverified' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $u->status === 'active' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500' }}">
                                    {{ $u->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 flex items-center justify-end gap-1.5">
                                <form action="{{ route('admin.users.login-as', $u->id) }}" method="POST" class="inline" target="_blank">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500 hover:text-slate-950 rounded-lg font-bold transition flex items-center gap-1" title="Login into user account">
                                        <i class="fa-solid fa-right-to-bracket text-xs"></i>
                                        <span>Login As</span>
                                    </button>
                                </form>
                                <form action="{{ route('admin.users.toggle-phone-verify', $u->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 {{ $u->isPhoneVerified() ? 'bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500 hover:text-slate-950' : 'bg-purple-500/10 text-purple-500 hover:bg-purple-500 hover:text-white' }} rounded-lg font-bold transition flex items-center gap-1" title="{{ $u->isPhoneVerified() ? 'Click to mark Number as Unverified' : 'Click to mark Number as Verified' }}">
                                        <i class="fa-solid {{ $u->isPhoneVerified() ? 'fa-mobile-screen-button' : 'fa-phone-slash' }} text-xs"></i>
                                        <span>{{ $u->isPhoneVerified() ? 'Verified No.' : 'Verify No.' }}</span>
                                    </button>
                                </form>
                                <button @click="selectedUser = {{ json_encode($u) }}; editUserModal = true" class="px-3 py-1.5 bg-blue-500/10 text-blue-500 rounded-lg font-bold hover:bg-blue-500 hover:text-white transition">
                                    Edit
                                </button>
                                <button @click="selectedUser = {{ json_encode($u) }}; walletModal = true" class="px-3 py-1.5 bg-amber-400/10 text-amber-500 rounded-lg font-bold hover:bg-amber-400 hover:text-slate-950 transition">
                                    Adjust Balance
                                </button>
                                <form action="{{ route('admin.users.toggle-ban', $u->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 {{ $u->status === 'banned' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-amber-500/10 text-amber-500' }} rounded-lg font-bold hover:opacity-80 transition">
                                        {{ $u->status === 'banned' ? 'Unban' : 'Ban' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.users.destroy', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete user @{{ $u->username }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 bg-rose-600/10 text-rose-500 rounded-lg font-bold hover:bg-rose-600 hover:text-white transition">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-400 text-xs">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700">
            {{ $users->links() }}
        </div>
    </div>

    <!-- Edit User Modal -->
    <div x-show="editUserModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="editUserModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-black text-gray-900 dark:text-white">Edit User Account</h3>
                <span class="text-xs text-amber-500 font-mono font-bold" x-text="'@' + selectedUser.username"></span>
            </div>
            
            <form :action="'/admin/users/' + selectedUser.id + '/update'" method="POST" class="space-y-4">
                @csrf
                
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Full Name</label>
                    <input type="text" name="name" :value="selectedUser.name" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Phone Number</label>
                        <input type="text" name="phone" :value="selectedUser.phone" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Email Address</label>
                        <input type="email" name="email" :value="selectedUser.email" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Role</label>
                        <select name="user_type" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="player" :selected="selectedUser.user_type === 'player'">Player</option>
                            <option value="agent" :selected="selectedUser.user_type === 'agent'">Agent</option>
                            <option value="admin" :selected="selectedUser.user_type === 'admin'">Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Status</label>
                        <select name="status" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="active" :selected="selectedUser.status === 'active'">Active</option>
                            <option value="suspended" :selected="selectedUser.status === 'suspended'">Suspended</option>
                            <option value="banned" :selected="selectedUser.status === 'banned'">Banned</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">KYC Status</label>
                        <select name="kyc_status" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="unverified" :selected="selectedUser.kyc_status === 'unverified'">Unverified</option>
                            <option value="verified" :selected="selectedUser.kyc_status === 'verified'">Verified</option>
                            <option value="pending" :selected="selectedUser.kyc_status === 'pending'">Pending</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Number Verify</label>
                        <select name="phone_verified" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="unverified" :selected="!selectedUser.is_phone_verified">Unverified</option>
                            <option value="verified" :selected="Boolean(selectedUser.is_phone_verified)">Verified</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 border-t border-gray-100 dark:border-slate-700 pt-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">New Password (Optional)</label>
                        <input type="password" name="password" placeholder="Leave blank to keep" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>

                </div>

                <!-- Allow Play Without Deposit Toggle -->
                <div class="p-3 bg-gray-50 dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-bold text-gray-900 dark:text-white">Allow Play Without Deposit</label>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400">If ON, this player can play all games without completing a first deposit.</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="allow_play_without_deposit" value="1" :checked="Boolean(selectedUser.allow_play_without_deposit)" class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                    </label>
                </div>

                <!-- Turnover Rules ON/OFF Toggle -->
                <div class="p-3 bg-gray-50 dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-700 flex items-center justify-between mt-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-900 dark:text-white">Turnover Rules OFF (Exempt from Turnover)</label>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400">If enabled (ON), Turnover Rules are OFF for this player. No turnover completion is required.</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="skip_turnover" value="1" :checked="Boolean(selectedUser.skip_turnover)" class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-purple-600"></div>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="editUserModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Balance Modal -->
    <div x-show="walletModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="walletModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-2">Adjust User Wallet</h3>
            <p class="text-xs text-amber-500 font-bold mb-4" x-text="'Target User: ' + selectedUser.username"></p>
            <form :action="'/admin/users/' + selectedUser.id + '/balance'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Adjustment Type</label>
                    <select name="type" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                        <option value="add">Add Funds (+)</option>
                        <option value="subtract">Subtract Funds (-)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Target Wallet</label>
                    <select name="wallet_type" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                        <option value="main">Main Wallet</option>
                        <option value="bonus">Bonus Balance</option>
                        <option value="referral">Referral Wallet</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Amount (BDT)</label>
                    <input type="number" step="0.01" min="0.01" name="amount" required placeholder="500.00" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Reason / Note</label>
                    <input type="text" name="reason" required placeholder="Deposit correction" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>
                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="walletModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Update Balance</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create User Modal -->
    <div x-show="createUserModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="createUserModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-4">Create New Account</h3>
            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Full Name</label>
                    <input type="text" name="name" required placeholder="John Doe" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Username</label>
                        <input type="text" name="username" required placeholder="johndoe" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Phone Number</label>
                        <input type="text" name="phone" required placeholder="01700000000" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Password</label>
                        <input type="password" name="password" required placeholder="••••••••" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Account Role</label>
                        <select name="user_type" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="player">Player</option>
                            <option value="agent">Agent</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <!-- Number Verification Status -->
                <div class="p-3 bg-emerald-500/10 border border-emerald-500/20 rounded-xl">
                    <label class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="phone_verified" value="1" checked class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-400">
                        <span>নম্বর সরাসরি ভেরিফাইড হিসেবে সংরক্ষণ করুন (Mark Number as Verified)</span>
                    </label>
                </div>

                <!-- Welcome Registration Bonus Controls -->
                <div class="p-3 bg-amber-500/10 border border-amber-500/20 rounded-xl space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="apply_welcome_bonus" value="1" checked class="w-4 h-4 rounded text-amber-500 focus:ring-amber-400">
                            <span>Welcome Registration Bonus যোগ করুন</span>
                        </label>
                        <span class="text-[10px] text-amber-500 font-semibold">(Default: ৳{{ \App\Models\Setting::get('register_bonus_amount', '50.00') }})</span>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-500 dark:text-slate-400 mb-1">কাস্টম বোনাস পরিমাণ (ঐচ্ছিক, খালি রাখলে সিস্টেম ডিফল্ট)</label>
                        <input type="number" step="0.01" min="0" name="custom_bonus_amount" placeholder="e.g. 50.00" class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="createUserModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Create User</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
