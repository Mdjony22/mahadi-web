@extends('layouts.admin')

@section('title', 'Agent Management')
@section('page_title', 'Agent Management & Commission Controls')
@section('page_description', 'Manage agent accounts, view Main & Commission balances, configure custom commission rates, adjust working capital, and control account states.')

@section('content')
<div x-data="{ createAgentModal: false, editAgentModal: false, walletModal: false, commissionSettingsModal: false, commissionDeductModal: false, selectedAgent: {} }">

    <!-- Stat Cards Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-5 sm:mb-6">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400">Total Agents</span>
                <div class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($totalAgents) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-users-gear"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400">Active Agents</span>
                <div class="text-xl sm:text-2xl font-black text-emerald-500 mt-1">{{ number_format($activeAgents) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-user-check"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400">Total Main Balance</span>
                <div class="text-xl sm:text-2xl font-black text-amber-500 mt-1">৳ {{ number_format($totalAgentBalance, 2) }}</div>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] sm:text-xs font-semibold text-gray-500 dark:text-slate-400">Total Commission</span>
                <div class="text-xl sm:text-2xl font-black text-emerald-400 mt-1">৳ {{ number_format($totalCommissionBalance ?? 0, 2) }}</div>
                <span class="text-[9px] sm:text-[10px] text-slate-400 font-normal">Pending Conversion</span>
            </div>
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-lg sm:text-xl font-bold shrink-0">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>
    </div>

    <!-- Top Action Bar & Filter Controls -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 mb-5 sm:mb-6">
        <form method="GET" class="flex flex-wrap items-center gap-2 sm:gap-3 w-full md:w-auto">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search agent code, name, phone..." class="flex-1 sm:flex-none bg-white dark:bg-slate-800 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            
            <select name="status" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs px-3 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>

            <button type="submit" class="px-3.5 py-2.5 bg-slate-800 dark:bg-slate-700 text-white text-xs font-bold rounded-xl hover:bg-slate-700">Filter</button>
        </form>

        <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
            <!-- Agent Financial History & Ledger Link -->
            <a href="{{ route('admin.agents.financial-history') }}" class="flex-1 sm:flex-none px-3.5 py-2.5 bg-indigo-500/10 hover:bg-indigo-500 text-indigo-400 hover:text-white border border-indigo-500/30 text-xs font-bold rounded-xl transition flex items-center justify-center gap-1.5" title="View detailed financial history and commission ledger for all agents">
                <i class="fa-solid fa-chart-line"></i>
                <span>Financial History</span>
            </a>

            <!-- Manual Commission Conversion Trigger -->
            <form action="{{ route('admin.agents.convert-commissions') }}" method="POST" onsubmit="return confirm('Convert all accumulated agent commission balances (Total: ৳{{ number_format($totalCommissionBalance ?? 0, 2) }}) to Main Balance now?');" class="flex-1 sm:flex-none">
                @csrf
                <button type="submit" class="w-full px-3.5 py-2.5 bg-emerald-500/10 hover:bg-emerald-500 text-emerald-400 hover:text-slate-950 border border-emerald-500/30 text-xs font-bold rounded-xl transition flex items-center justify-center gap-1.5" title="Convert all accumulated agent commissions to main working balance">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>Convert All (৳{{ number_format($totalCommissionBalance ?? 0, 0) }})</span>
                </button>
            </form>

            <!-- Commission Rate & Auto-Convert Settings -->
            <button @click="commissionSettingsModal = true" class="flex-1 sm:flex-none px-3.5 py-2.5 bg-slate-800 dark:bg-slate-700 hover:bg-slate-700 text-amber-400 text-xs font-bold rounded-xl border border-slate-700/60 shadow transition flex items-center justify-center gap-1.5" title="Configure global commission rates and auto conversion">
                <i class="fa-solid fa-sliders"></i>
                <span>Commission Settings</span>
            </button>

            <button @click="createAgentModal = true" class="flex-1 sm:flex-none px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Create Agent</span>
            </button>
        </div>
    </div>

    <!-- Agents Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[750px]">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-6 py-4">Agent Info</th>
                        <th class="px-6 py-4">Code</th>
                        <th class="px-6 py-4">Main Balance</th>
                        <th class="px-6 py-4">Commission Balance</th>
                        <th class="px-6 py-4">Withdraw Commission</th>
                        <th class="px-6 py-4">Top-Up Commission</th>
                        <th class="px-6 py-4 text-center">User Panel List</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($agents as $a)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $a->name }}</div>
                                <div class="text-[11px] text-amber-500 font-mono">@ {{ $a->username }} • {{ $a->phone }}</div>
                                <div class="text-[10px] text-gray-400 font-mono">{{ $a->email }}</div>
                            </td>
                            <td class="px-6 py-4 font-mono">
                                <span class="px-2.5 py-1 bg-amber-400/10 text-amber-400 font-black rounded-lg text-xs border border-amber-400/20">
                                    {{ $a->code }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-amber-400 text-sm">৳ {{ number_format($a->balance, 2) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-emerald-400 text-sm">৳ {{ number_format($a->commission_balance ?? 0, 2) }}</div>
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-300">
                                @if($a->withdraw_commission_rate !== null && (float)$a->withdraw_commission_rate > 0)
                                    <span class="text-amber-400 font-black">{{ $a->withdraw_commission_rate }}%</span>
                                    <span class="text-[9px] text-emerald-400 font-bold uppercase ml-1">(Custom)</span>
                                @else
                                    <span class="text-slate-400">Global Default ({{ \App\Models\Setting::get('agent_withdraw_commission_rate', '2.00') }}%)</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-300">
                                <span class="text-blue-400 font-black">{{ $a->commission_rate }}%</span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <form action="{{ route('admin.agents.toggle-visibility', $a->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition shadow-sm {{ $a->is_visible_to_players ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/30 hover:bg-emerald-500 hover:text-white' : 'bg-gray-100 dark:bg-slate-700/60 text-gray-400 border border-gray-300 dark:border-slate-600 hover:bg-gray-200 dark:hover:bg-slate-600' }}" title="{{ $a->is_visible_to_players ? 'Click to hide this agent from player panel list' : 'Click to show this agent in player panel list' }}">
                                        <i class="fa-solid {{ $a->is_visible_to_players ? 'fa-square-check text-emerald-500' : 'fa-square text-gray-400' }} text-sm"></i>
                                        <span>{{ $a->is_visible_to_players ? 'Show (তালিকায়)' : 'Hide (লুকানো)' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4">
                                <form action="{{ route('admin.agents.toggle', $a->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $a->is_active ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20' }}">
                                        {{ $a->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2 flex items-center justify-end gap-1.5">
                                @if((float)($a->commission_balance ?? 0) > 0)
                                    <form action="{{ route('admin.agents.convert-commissions') }}" method="POST" class="inline" onsubmit="return confirm('Agent {{ $a->name }}-এর ৳{{ number_format($a->commission_balance, 2) }} কমিশন মেইন ব্যালেন্সে কনভার্ট করতে চান?');">
                                        @csrf
                                        <input type="hidden" name="agent_id" value="{{ $a->id }}">
                                        <button type="submit" class="px-2.5 py-1.5 bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500 hover:text-slate-950 rounded-lg text-xs font-bold transition flex items-center gap-1" title="Convert this agent's commission balance to main balance">
                                            <i class="fa-solid fa-arrows-rotate text-xs"></i>
                                            <span>Convert (৳{{ number_format($a->commission_balance, 0) }})</span>
                                        </button>
                                    </form>
                                @endif

                                <button @click="selectedAgent = {{ json_encode($a) }}; commissionDeductModal = true" class="px-2.5 py-1.5 bg-rose-500/10 text-rose-400 hover:bg-rose-500 hover:text-white rounded-lg text-xs font-bold transition flex items-center gap-1" title="Deduct / Reverse Commission or Working Balance for {{ $a->name }}">
                                    <i class="fa-solid fa-minus text-xs"></i>
                                    <span>Minus</span>
                                </button>

                                <form action="{{ route('admin.agents.login-as', $a->id) }}" method="POST" class="inline" target="_blank">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500 hover:text-slate-950 rounded-lg font-bold transition flex items-center gap-1" title="Login into agent portal account">
                                        <i class="fa-solid fa-right-to-bracket text-xs"></i>
                                        <span>Login As</span>
                                    </button>
                                </form>
                                <button @click="selectedAgent = {{ json_encode($a) }}; editAgentModal = true" class="px-3 py-1.5 bg-blue-500/10 text-blue-500 rounded-lg font-bold hover:bg-blue-500 hover:text-white transition">
                                    Edit
                                </button>
                                <button @click="selectedAgent = {{ json_encode($a) }}; walletModal = true" class="px-3 py-1.5 bg-amber-400/10 text-amber-500 rounded-lg font-bold hover:bg-amber-400 hover:text-slate-950 transition">
                                    Adjust Balance
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-400 text-xs">No agents found matching filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700">
            {{ $agents->links() }}
        </div>
    </div>

    <!-- Edit Agent Modal -->
    <div x-show="editAgentModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="editAgentModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-black text-gray-900 dark:text-white">Edit Agent Profile</h3>
                <span class="text-xs text-amber-500 font-mono font-bold" x-text="'Code: ' + selectedAgent.code"></span>
            </div>
            
            <form :action="'/admin/agents/' + selectedAgent.id + '/update'" method="POST" class="space-y-4">
                @csrf
                
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Agent Name</label>
                    <input type="text" name="name" :value="selectedAgent.name" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Agent Code</label>
                        <input type="text" name="code" :value="selectedAgent.code" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-amber-400 font-mono font-bold rounded-xl p-3 uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Phone Number</label>
                        <input type="text" name="phone" :value="selectedAgent.phone" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Email Address</label>
                    <input type="email" name="email" :value="selectedAgent.email" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>

                <!-- Custom Commission Controls -->
                <div class="grid grid-cols-2 gap-3 p-3.5 bg-slate-950/60 rounded-2xl border border-slate-700/60">
                    <div>
                        <label class="block text-xs font-bold text-amber-400 mb-1">Withdraw Commission Rate (%)</label>
                        <input type="number" step="0.1" min="0" max="100" name="withdraw_commission_rate" :value="selectedAgent.withdraw_commission_rate" placeholder="e.g. 2.5 (blank = global)" class="w-full bg-slate-900 border border-slate-700 text-xs text-white rounded-xl p-2.5 font-bold">
                        <span class="text-[10px] text-slate-400 mt-1 block">Custom rate for Agent Withdrawals</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-blue-400 mb-1">Top-Up Commission Rate (%)</label>
                        <input type="number" step="0.1" min="0" max="100" name="commission_rate" :value="selectedAgent.commission_rate" placeholder="e.g. 5.0" class="w-full bg-slate-900 border border-slate-700 text-xs text-white rounded-xl p-2.5 font-bold">
                        <span class="text-[10px] text-slate-400 mt-1 block">Custom rate for Player Top-Up</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Status</label>
                        <select name="status" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="active" :selected="selectedAgent.status === 'active'">Active</option>
                            <option value="inactive" :selected="selectedAgent.status === 'inactive'">Inactive</option>
                            <option value="suspended" :selected="selectedAgent.status === 'suspended'">Suspended</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">New Password (Optional)</label>
                        <input type="password" name="password" placeholder="Leave blank to keep" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="editAgentModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Agent Balance Adjustment Modal -->
    <div x-show="walletModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="walletModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-2">Adjust Agent Main Balance</h3>
            <p class="text-xs text-amber-500 font-bold mb-4" x-text="'Target Agent: ' + selectedAgent.name + ' (' + selectedAgent.code + ')'"></p>
            <form :action="'/admin/agents/' + selectedAgent.id + '/balance'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Adjustment Type</label>
                    <select name="type" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                        <option value="add">Add Agent Funds (+)</option>
                        <option value="subtract">Subtract Agent Funds (-)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Amount (BDT)</label>
                    <input type="number" step="0.01" min="0.01" name="amount" required placeholder="1000.00" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 font-bold">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Reason / Note</label>
                    <input type="text" name="reason" required placeholder="Working capital replenishment" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>
                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="walletModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Update Balance</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Agent Modal -->
    <div x-show="createAgentModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="createAgentModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-4">Create New Agent Account</h3>
            <form action="{{ route('admin.agents.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Agent Full Name</label>
                    <input type="text" name="name" required placeholder="Master Agent 1" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Username</label>
                        <input type="text" name="username" required placeholder="agent1" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Agent Code (Optional)</label>
                        <input type="text" name="code" placeholder="AGT101 (Auto if blank)" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 uppercase font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Phone Number</label>
                        <input type="text" name="phone" required placeholder="01600000000" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Password</label>
                        <input type="password" name="password" required placeholder="••••••••" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Withdraw Comm (%)</label>
                        <input type="number" step="0.1" min="0" max="100" name="withdraw_commission_rate" placeholder="Default 2.0" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Top-Up Comm (%)</label>
                        <input type="number" step="0.1" min="0" max="100" name="commission_rate" placeholder="Default 5.0" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 mb-1">Initial Main Bal (BDT)</label>
                        <input type="number" step="0.01" min="0" name="initial_balance" placeholder="0.00" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-3">
                    <button type="button" @click="createAgentModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Create Agent</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Commission Settings Modal -->
    <div x-show="commissionSettingsModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="commissionSettingsModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-slate-700">
                <h3 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-sliders text-amber-400"></i>
                    <span>Agent Commission & Conversion Settings</span>
                </h3>
                <button @click="commissionSettingsModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-white font-bold">&times;</button>
            </div>

            <form action="{{ route('admin.agents.commission-settings') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Global Default Top-Up Commission Rate (%)
                    </label>
                    <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" name="agent_topup_commission_rate" 
                               value="{{ \App\Models\Setting::get('agent_topup_commission_rate', \App\Models\Setting::get('agent_commission_rate', '5.0')) }}" 
                               required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 pr-8 font-bold">
                        <span class="absolute right-3 top-3 text-xs font-bold text-gray-400">%</span>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1">Default commission rate credited to agents when topping up player balances.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Global Default Withdraw Commission Rate (%)
                    </label>
                    <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" name="agent_withdraw_commission_rate" 
                               value="{{ \App\Models\Setting::get('agent_withdraw_commission_rate', '2.0') }}" 
                               required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 pr-8 font-bold">
                        <span class="absolute right-3 top-3 text-xs font-bold text-gray-400">%</span>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1">Default commission rate credited to agents when processing player cashouts.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Midnight Automatic Commission Conversion
                    </label>
                    <select name="agent_auto_convert_commission" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 font-bold">
                        <option value="1" {{ \App\Models\Setting::get('agent_auto_convert_commission', '1') === '1' ? 'selected' : '' }}>Enabled (Auto convert daily at 12:00 AM)</option>
                        <option value="0" {{ \App\Models\Setting::get('agent_auto_convert_commission', '1') === '0' ? 'selected' : '' }}>Disabled (Manual Admin Trigger Only)</option>
                    </select>
                    <p class="text-[10px] text-gray-400 mt-1">Controls whether accumulated commission automatically moves to Main Balance every midnight.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Direct Agent Cashout (agent deducts player balance)
                    </label>
                    <select name="agent_direct_cashout_enabled" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 font-bold">
                        <option value="0" {{ \App\Models\Setting::get('agent_direct_cashout_enabled', '0') !== '1' ? 'selected' : '' }}>Disabled (Recommended: players request cashout themselves)</option>
                        <option value="1" {{ \App\Models\Setting::get('agent_direct_cashout_enabled', '0') === '1' ? 'selected' : '' }}>Enabled (any agent can deduct any player's balance)</option>
                    </select>
                    <p class="text-[10px] text-gray-400 mt-1">When disabled, cashouts go only through the player-initiated agent withdraw request flow.</p>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="commissionSettingsModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-slate-300 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow">Save Settings</button>
                </div>
            </form>
        </div>
    <!-- Commission Deduct / Reverse Modal -->
    <div x-show="commissionDeductModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="commissionDeductModal = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-slate-700">
                <div>
                    <h3 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-rose-500/10 text-rose-500 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-minus"></i>
                        </span>
                        <span>Minus / Deduct Agent Balance</span>
                    </h3>
                    <p class="text-[11px] text-gray-400 mt-0.5" x-text="selectedAgent.name + ' (' + selectedAgent.code + ')'"></p>
                </div>
                <button type="button" @click="commissionDeductModal = false" class="text-gray-400 hover:text-white p-1 rounded-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="grid grid-cols-2 gap-2 p-3 bg-gray-50 dark:bg-slate-900/60 rounded-xl border border-gray-100 dark:border-slate-700/60 text-xs">
                <div>
                    <div class="text-[10px] text-gray-400 uppercase font-semibold">Comm Balance</div>
                    <div class="text-sm font-black text-emerald-400 mt-0.5">৳ <span x-text="parseFloat(selectedAgent.commission_balance || 0).toFixed(2)"></span></div>
                </div>
                <div>
                    <div class="text-[10px] text-gray-400 uppercase font-semibold">Main Balance</div>
                    <div class="text-sm font-black text-amber-400 mt-0.5">৳ <span x-text="parseFloat(selectedAgent.balance || 0).toFixed(2)"></span></div>
                </div>
            </div>

            <form action="{{ route('admin.agents.deduct-commission') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="agent_id" :value="selectedAgent.id">

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Deduct From (উৎস)
                    </label>
                    <select name="deduct_from" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 font-bold">
                        <option value="commission_balance">Commission Balance (কমিশন ব্যালেন্স)</option>
                        <option value="balance">Main Working Capital Balance (মেইন ব্যালেন্স)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Deduct Amount (BDT)
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-3 text-xs font-bold text-gray-400">৳</span>
                        <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 pl-7 font-black">
                    </div>
                    <p class="text-[10px] text-rose-400 mt-1">কখনোই ব্যালেন্স নেগেটিভ করা যাবে না; পর্যাপ্ত ব্যালেন্স থাকতে হবে।</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">
                        Reason / Audit Note (কারণ)
                    </label>
                    <input type="text" name="reason" required placeholder="ভুল কমিশন এডজাস্টমেন্ট / জরিমানা / রিকভারি" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="commissionDeductModal = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-slate-300 text-xs font-bold rounded-xl">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs rounded-xl shadow flex items-center gap-1.5">
                        <i class="fa-solid fa-minus text-xs"></i>
                        <span>Confirm Deduct (Minus)</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
