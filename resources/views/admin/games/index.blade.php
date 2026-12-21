@extends('layouts.admin')

@section('title', 'Games & Software Suite Management')
@section('page_title', '🎮 Games & Provider API Management')
@section('page_description', 'Manage games, customized Game Codes (e.g. PGS_126), and secure backend Game Provider API credentials.')

@section('content')
<div x-data="gamesManagement()" class="space-y-6">

    <!-- Stat Cards Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Total Games</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-gamepad"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Active Games</span>
                <div class="text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['active'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-circle-play"></i>
            </div>
        </div>

        <a href="{{ route('admin.games.index', ['category_id' => 'hot']) }}" class="bg-white dark:bg-slate-800 rounded-2xl p-5 border {{ request('category_id') === 'hot' ? 'border-rose-500 ring-2 ring-rose-500/20 shadow-rose-500/10' : 'border-gray-100 dark:border-slate-700/60' }} shadow-sm flex items-center justify-between hover:border-rose-400 transition cursor-pointer group" title="Click to filter Hot Games & manage sort order">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 group-hover:text-rose-500 transition flex items-center gap-1.5">
                    <span>Hot Games</span>
                    @if(request('category_id') === 'hot')
                        <span class="px-1.5 py-0.5 rounded text-[9px] bg-rose-500 text-white font-bold">ACTIVE FILTER</span>
                    @endif
                </span>
                <div class="text-2xl font-black text-rose-500 mt-1">{{ number_format($stats['hot'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-xl font-bold group-hover:scale-110 transition">
                <i class="fa-solid fa-fire"></i>
            </div>
        </a>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Trashed Games</span>
                <div class="text-2xl font-black text-amber-500 mt-1">{{ number_format($stats['trashed'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-trash-can"></i>
            </div>
        </div>
    </div>

    <!-- 1. SoftAPI Live Provider API Configuration & Auto Sync Panel -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-gray-100 dark:border-slate-700/60 pb-4 mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-server text-amber-400"></i>
                    <span>SoftAPI (World Casino API) Integration</span>
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded {{ $apiConfig['api_enabled'] ? 'bg-emerald-500/20 text-emerald-500' : 'bg-rose-500/20 text-rose-500' }}">
                        {{ $apiConfig['api_enabled'] ? 'API ACTIVE' : 'API DISABLED' }}
                    </span>
                </h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">High-security AES-256-ECB seamless backend game integration, auto-sync, and live GGR billing wallet monitor.</p>
            </div>

            <div class="flex items-center gap-3 flex-wrap">
                <!-- Live GGR Balance Badge -->
                <div class="px-3.5 py-1.5 rounded-xl bg-amber-400/10 border border-amber-400/30 text-xs font-black text-amber-400 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>GGR Wallet: ৳ {{ number_format($ggrWallet['wallet'] ?? 0, 2) }} {{ $ggrWallet['currency'] ?? 'BDT' }}</span>
                </div>

                <!-- Auto Sync Button (Opens Filter Modal) -->
                <button type="button" @click="syncModalOpen = true" class="px-3.5 py-2 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-slate-950 font-black text-xs rounded-xl shadow transition flex items-center gap-1.5">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>Auto-Sync Games</span>
                </button>

                <button @click="apiConfigOpen = !apiConfigOpen" class="px-3 py-2 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-xs font-bold text-gray-800 dark:text-white rounded-xl transition flex items-center gap-1.5">
                    <span x-text="apiConfigOpen ? 'Hide Credentials ▲' : 'API Credentials ▼'"></span>
                </button>
            </div>
        </div>

        <!-- API Form Collapsible -->
        <div x-show="apiConfigOpen" x-transition class="mt-4">
            <form action="{{ route('admin.games.api-config') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Provider API Base URL</label>
                        <input type="url" name="api_url" value="{{ $apiConfig['api_url'] }}" required placeholder="https://..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <span class="text-[10px] text-gray-400 mt-0.5 block">Endpoint for game launch, providers, games, and demo</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">SoftAPI Account Token</label>
                        <input type="password" name="api_token" value="" autocomplete="new-password" placeholder="{{ !empty($apiConfig['api_token']) ? '•••••••••••• (Configured — leave blank to keep)' : 'Enter API token' }}" {{ empty($apiConfig['api_token']) ? 'required' : '' }} class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono text-amber-500 rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <span class="text-[10px] text-gray-400 mt-0.5 block">SoftAPI operator token (never echoed back into page HTML)</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Provider API Secret (32 Characters AES-256 Key)</label>
                        <div class="relative">
                            <input :type="showSecret ? 'text' : 'password'" name="api_secret" value="" autocomplete="new-password" placeholder="{{ !empty($apiConfig['api_secret']) ? '•••••••••••••••••••••••••••••••• (Configured — leave blank to keep)' : '32-char secret key' }}" {{ empty($apiConfig['api_secret']) ? 'required' : '' }} class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono text-amber-500 rounded-xl p-3 pr-12 focus:outline-none focus:ring-2 focus:ring-amber-400">
                            <button type="button" @click="showSecret = !showSecret" class="absolute right-3 top-3 text-xs text-gray-400 hover:text-white">
                                <span x-text="showSecret ? 'Hide' : 'Show'"></span>
                            </button>
                        </div>
                        <span class="text-[10px] text-rose-400 mt-0.5 flex items-center gap-1">
                            <i class="fa-solid fa-lock text-[9px]"></i>
                            <span>AES-256-ECB Secret Key for server-side payload encryption</span>
                        </span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Default Play Currency</label>
                        <input type="text" name="currency" value="{{ $apiConfig['currency'] ?? 'BDT' }}" required placeholder="BDT" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400 uppercase">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Your Settle / Bet Callback URL (Configured for SoftAPI)</label>
                        <div class="flex items-center gap-2">
                            <input type="text" readonly value="{{ route('game.callback') }}" class="w-full bg-gray-100 dark:bg-slate-950/80 border border-gray-200 dark:border-slate-700 text-xs font-mono text-emerald-400 rounded-xl p-3 select-all">
                        </div>
                        <span class="text-[10px] text-gray-400 mt-0.5 block">Webhook endpoint for bet and win settlements</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Custom Home / Exit URL (Optional)</label>
                        <input type="text" name="home_url" value="{{ $apiConfig['home_url'] }}" placeholder="Leave blank to auto-detect (e.g. {{ url('/lobby') }})" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div class="flex items-center gap-6 pt-2 md:col-span-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="api_enabled" value="1" {{ $apiConfig['api_enabled'] ? 'checked' : '' }} class="w-4 h-4 text-amber-400 rounded focus:ring-0">
                            <span class="text-xs font-bold text-gray-900 dark:text-white">Enable SoftAPI Provider Connection</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="px-5 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition">
                        Save API Configuration
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 2. Games Data & Filters Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, provider, code..." class="bg-white dark:bg-slate-800 text-xs px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            
            <select name="category_id" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs px-3 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white font-medium focus:ring-2 focus:ring-amber-400">
                <option value="">All Categories</option>
                <option value="hot" {{ request('category_id') === 'hot' ? 'selected' : '' }} class="font-black text-rose-500">🔥 Hot Games ({{ $stats['hot'] ?? 0 }})</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name_en }}</option>
                @endforeach
            </select>

            <select name="status" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs px-3 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>

            <label class="flex items-center gap-2 text-xs text-gray-500 cursor-pointer">
                <input type="checkbox" name="trashed" value="1" onchange="this.form.submit()" {{ request('trashed') === '1' ? 'checked' : '' }} class="rounded text-amber-400 focus:ring-amber-400">
                <span>View Trashed</span>
            </label>

            <button type="submit" class="px-4 py-2.5 bg-slate-800 dark:bg-slate-700 text-white text-xs font-bold rounded-xl hover:bg-slate-700">Filter</button>
        </form>

        <div class="flex items-center gap-2 flex-wrap">
            @if(request('category_id') === 'hot')
                <button type="button" @click="saveBulkOrder()" :disabled="savingOrder" class="px-4 py-2.5 bg-gradient-to-r from-rose-600 to-amber-500 hover:from-rose-700 hover:to-amber-600 text-white font-bold text-xs rounded-xl shadow-lg transition flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk" x-show="!savingOrder"></i>
                    <i class="fa-solid fa-spinner fa-spin" x-show="savingOrder" style="display: none;"></i>
                    <span x-text="savingOrder ? 'সংরক্ষণ হচ্ছে...' : 'Save All Serial Numbers'">Save All Serial Numbers</span>
                </button>
            @endif

            <!-- Add New API Game Button -->
            <button @click="apiGameModalOpen = true" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-cloud-arrow-down"></i>
                <span>Add New API Game</span>
            </button>

            <!-- Manual Add New Game Button -->
            <button @click="createModalOpen = true" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add Manual Game</span>
            </button>
        </div>
    </div>

    @if(request('category_id') === 'hot')
        <!-- Hot Games Sorting Banner -->
        <div class="bg-gradient-to-r from-rose-500/10 via-amber-500/10 to-orange-500/10 border border-rose-500/30 rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-500 flex items-center justify-center text-lg font-bold shrink-0">
                    <i class="fa-solid fa-fire-flame-curved"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span>🔥 Hot Games Display Order & Serial Management</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white">{{ $games->total() }} Hot Games</span>
                    </h4>
                    <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5">
                        নিচের তালিকায় প্রতিটি গেমের <strong>Position / Serial Number</strong> নির্ধারণ করুন (১ম = 1, ২য় = 2, ৩য় = 3...)। পরিবর্তন করার পর সাথে সাথে বা <strong>"Save All Serial Numbers"</strong> বাটনে ক্লিক করে সেভ করুন। ইউজার প্যানেলের Hot Games সেকশনে ঠিক এই ক্রমেই গেমগুলো প্রদর্শিত হবে।
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" 
                        @click="saveBulkOrder()" 
                        :disabled="savingOrder"
                        class="px-4 py-2.5 bg-gradient-to-r from-rose-600 to-amber-500 hover:from-rose-700 hover:to-amber-600 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk" x-show="!savingOrder"></i>
                    <i class="fa-solid fa-spinner fa-spin" x-show="savingOrder" style="display: none;"></i>
                    <span x-text="savingOrder ? 'Saving...' : 'Save All Positions'">Save All Positions</span>
                </button>
            </div>
        </div>
    @endif

    <!-- Bulk Delete Form Controls Bar -->
    <div x-show="selectedGames.length > 0" x-transition class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-4 flex items-center justify-between gap-4">
        <div class="flex items-center gap-2 text-rose-500 font-bold text-xs">
            <i class="fa-solid fa-circle-check"></i>
            <span><span x-text="selectedGames.length"></span> টি গেম নির্বাচিত করা হয়েছে</span>
        </div>
        <form action="{{ route('admin.games.bulk-delete') }}" method="POST" onsubmit="return confirm('আপনি কি নিশ্চিত যে নির্বাচিত ' + selectedGames.length + 'টি গেম মুছে ফেলতে চান?')">
            @csrf
            <template x-for="id in selectedGames" :key="id">
                <input type="hidden" name="game_ids[]" :value="id">
            </template>
            <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-1.5">
                <i class="fa-solid fa-trash-can"></i>
                <span>বাল্ক-ডিলেট করুন (<span x-text="selectedGames.length"></span>)</span>
            </button>
        </form>
    </div>

    <!-- 3. Games Data Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-900/50 text-[11px] uppercase font-bold text-gray-500 dark:text-slate-400 tracking-wider">
                        <th class="px-4 py-4 text-center w-10">
                            <input type="checkbox" x-model="selectAll" @change="toggleAll()" class="w-4 h-4 text-amber-400 rounded focus:ring-0 cursor-pointer">
                        </th>
                        <th class="px-4 py-4 text-center w-28">
                            <span class="flex items-center justify-center gap-1">
                                <i class="fa-solid fa-arrow-down-1-9 text-amber-400"></i>
                                <span>Position #</span>
                            </span>
                        </th>
                        <th class="px-6 py-4">Thumbnail & Game</th>
                        <th class="px-6 py-4">Game UID / Code</th>
                        <th class="px-6 py-4">Category</th>
                        <th class="px-6 py-4">Provider</th>
                        <th class="px-6 py-4">RTP & Volatility</th>
                        <th class="px-4 py-4 text-center">Hot Game</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-xs">
                    @forelse($games as $game)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30">
                            <td class="px-4 py-4 text-center w-10">
                                <input type="checkbox" value="{{ $game->id }}" x-model="selectedGames" @change="updateSelectAllState()" class="game-checkbox w-4 h-4 text-amber-400 rounded focus:ring-0 cursor-pointer">
                            </td>
                            <td class="px-4 py-4 text-center">
                                <div class="inline-flex items-center gap-1 bg-white dark:bg-slate-900 p-1 rounded-xl border border-gray-200 dark:border-slate-700 shadow-sm">
                                    <input type="number" 
                                           name="orders[{{ $game->id }}]"
                                           value="{{ $game->sort_order }}" 
                                           min="0"
                                           class="game-sort-input w-14 px-1.5 py-1 text-center font-black font-mono text-xs rounded-lg border-0 bg-transparent text-gray-900 dark:text-amber-400 focus:ring-1 focus:ring-amber-400 focus:outline-none"
                                           id="sort_order_{{ $game->id }}"
                                           @keydown.enter.prevent="saveSingleOrder({{ $game->id }}, $el.value)"
                                           @change="saveSingleOrder({{ $game->id }}, $el.value)"
                                           title="Position / Serial Number">
                                    <button type="button" 
                                            @click="saveSingleOrder({{ $game->id }}, document.getElementById('sort_order_{{ $game->id }}').value)"
                                            title="Save serial number"
                                            class="w-6 h-6 flex items-center justify-center rounded-lg bg-amber-400/10 hover:bg-amber-400 text-amber-500 hover:text-slate-950 transition text-[11px]">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="px-6 py-4 flex items-center gap-3">
                                <img src="{{ asset($game->thumbnail) }}" alt="{{ $game->name }}" class="w-11 h-11 rounded-xl object-cover border border-gray-200 dark:border-slate-700">
                                <div>
                                    <div class="font-bold text-gray-900 dark:text-white text-sm flex items-center gap-1.5">
                                        <span>{{ $game->name }}</span>
                                        @if($game->is_hot)
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-rose-500 text-white">HOT</span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] text-gray-400 font-mono">{{ $game->slug }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 bg-amber-400/10 text-amber-500 font-mono font-bold text-xs rounded-lg border border-amber-400/20">
                                    {{ $game->game_uid ?: $game->game_code }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-semibold text-gray-700 dark:text-gray-300">
                                {{ $game->category->name_en ?? 'Uncategorized' }}
                            </td>
                            <td class="px-6 py-4 text-gray-500 dark:text-slate-400 font-medium">
                                {{ $game->provider }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-emerald-500">RTP {{ number_format($game->rtp, 1) }}%</div>
                                <div class="text-[10px] text-gray-400">{{ $game->volatility }}</div>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <button type="button" 
                                        @click="toggleGameHot({{ $game->id }})"
                                        id="hot_btn_{{ $game->id }}"
                                        title="Click to toggle Hot Game status"
                                        class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider transition inline-flex items-center justify-center gap-1 {{ $game->is_hot ? 'bg-rose-500/15 text-rose-500 border border-rose-500/30 hover:bg-rose-500 hover:text-white' : 'bg-gray-100 dark:bg-slate-700/60 text-gray-400 border border-transparent hover:text-rose-400 hover:border-rose-400/30' }}">
                                    <i class="fa-solid fa-fire"></i>
                                    <span>{{ $game->is_hot ? 'HOT' : 'Set Hot' }}</span>
                                </button>
                            </td>
                            <td class="px-6 py-4">
                                <form action="{{ route('admin.games.toggle', $game->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $game->is_active ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20' }}">
                                        {{ $game->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <a href="{{ route('games.demo.get', $game->id) }}" target="_blank" class="px-2.5 py-1.5 bg-emerald-500/10 text-emerald-400 rounded-lg text-xs font-bold hover:bg-emerald-500 hover:text-slate-950 transition inline-flex items-center gap-1" title="Test play demo">
                                    <i class="fa-solid fa-play text-[10px]"></i> Demo
                                </a>
                                <button type="button" @click="openEdit({{ $game->toJson() }})" class="px-3 py-1.5 bg-blue-500/10 text-blue-500 rounded-lg text-xs font-bold hover:bg-blue-500 hover:text-white transition">
                                    Edit
                                </button>
                                @if($game->trashed())
                                    <form action="{{ route('admin.games.restore', $game->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-emerald-500/10 text-emerald-500 rounded-lg text-xs font-bold hover:bg-emerald-500 hover:text-white transition">
                                            Restore
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.games.destroy', $game->id) }}" method="POST" class="inline" onsubmit="return confirm('Permanently delete this game?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-500/10 text-rose-500 rounded-lg text-xs font-bold hover:bg-rose-500 hover:text-white transition">
                                            Permanently Delete
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.games.destroy', $game->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this game?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-500/10 text-rose-500 rounded-lg text-xs font-bold hover:bg-rose-500 hover:text-white transition">
                                            Delete
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-12 text-center text-gray-400 text-xs">No games found matching your search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($games->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700">
                {{ $games->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: FILTERED AUTO-SYNC GAMES -->
    <div x-show="syncModalOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div class="bg-white dark:bg-slate-800 rounded-2xl w-full max-w-md p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3 mb-4">
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-arrows-rotate text-emerald-400"></i>
                    <span>Auto-Sync Games Filter</span>
                </h3>
                <button @click="syncModalOpen = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
            </div>

            <form action="{{ route('admin.games.sync-api') }}" method="POST" class="space-y-4" onsubmit="this.querySelector('button[type=submit]').disabled = true; this.querySelector('button[type=submit]').innerText = 'Syncing...';">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Select Provider (Brand)</label>
                    <select name="brand_id" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <option value="">All Supported Providers</option>
                        @foreach($providers as $prov)
                            <option value="{{ $prov->brand_id }}">{{ $prov->name }} (Brand #{{ $prov->brand_id }})</option>
                        @endforeach
                    </select>
                    <span class="text-[10px] text-gray-400 mt-1 block">নির্দিষ্ট প্রোভাইডরের গেম লোড করতে প্রোভাইডার সিলেক্ট করুন।</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Fetch Limit (গেম সংখ্যা)</label>
                    <select name="limit" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <option value="50">50 Games</option>
                        <option value="100" selected>100 Games (Recommended)</option>
                        <option value="200">200 Games</option>
                        <option value="500">500 Games</option>
                        <option value="1000">1000 Games</option>
                        <option value="0">All Games (No Limit)</option>
                    </select>
                    <span class="text-[10px] text-amber-500 mt-1 block">একসাথে ১০-১৫ হাজার গেম লোড এড়াতে লিমিট ব্যবহার করুন।</span>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="syncModalOpen = false" class="px-4 py-2 bg-slate-700 text-white rounded-xl text-xs font-bold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-gradient-to-r from-emerald-500 to-teal-600 text-slate-950 font-black rounded-xl text-xs shadow">Start Auto-Sync</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: ADD NEW API GAME (SEARCH & IMPORT) -->
    <div x-show="apiGameModalOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div class="bg-white dark:bg-slate-800 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3 mb-4">
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-cloud-arrow-down text-indigo-400"></i>
                    <span>Add New API Game</span>
                </h3>
                <button @click="apiGameModalOpen = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
            </div>

            <div class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">1. Select Provider *</label>
                        <select x-model="apiSearch.brand_id" @change="if (apiSearch.brand_id) performApiSearch(false)" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                            <option value="">All Providers</option>
                            @foreach($providers as $prov)
                                <option value="{{ $prov->brand_id }}">{{ $prov->name }} (Brand #{{ $prov->brand_id }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">2. Target Category *</label>
                        <select x-model="apiSearch.game_category_id" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name_en }} ({{ $cat->name_bn }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">3. Search Game Name or Code</label>
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="apiSearch.query" @keydown.enter.prevent="performApiSearch()" placeholder="Search game name (e.g. Gates of Olympus, Aviator)..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                        <button type="button" @click="performApiSearch()" :disabled="apiSearch.loading" class="px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow transition whitespace-nowrap flex items-center gap-1.5">
                            <i class="fa-solid fa-magnifying-glass" x-show="!apiSearch.loading"></i>
                            <i class="fa-solid fa-spinner fa-spin" x-show="apiSearch.loading" style="display: none;"></i>
                            <span>Search API</span>
                        </button>
                    </div>
                </div>

                <!-- Results Section -->
                <div class="pt-2 border-t border-gray-100 dark:border-slate-700">
                    <template x-if="apiSearch.loading">
                        <div class="py-8 text-center text-gray-400 text-xs flex items-center justify-center gap-2">
                            <i class="fa-solid fa-spinner fa-spin text-lg text-indigo-400"></i>
                            <span>Fetching games from provider API...</span>
                        </div>
                    </template>

                    <template x-if="!apiSearch.loading && apiSearch.message">
                        <div class="py-4 text-center text-amber-500 text-xs font-semibold" x-text="apiSearch.message"></div>
                    </template>

                    <template x-if="!apiSearch.loading && apiSearch.results.length > 0">
                        <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                            <div class="text-xs font-bold text-gray-400 mb-2">Found <span x-text="apiSearch.results.length"></span> games:</div>
                            <template x-for="g in apiSearch.results" :key="g.game_uid">
                                <div class="p-3 bg-gray-50 dark:bg-slate-900/60 rounded-xl border border-gray-200 dark:border-slate-700 flex items-center justify-between gap-3 hover:border-indigo-500/50 transition">
                                    <div class="flex items-center gap-3">
                                        <img :src="g.logo || '{{ asset('images/game-placeholder.jpg') }}'" class="w-10 h-10 rounded-lg object-cover bg-slate-800 border border-slate-700">
                                        <div>
                                            <div class="font-bold text-gray-900 dark:text-white text-xs" x-text="g.name"></div>
                                            <div class="text-[10px] text-gray-400 font-mono">Code: <span class="text-amber-400" x-text="g.game_uid"></span> | Provider: <span x-text="g.provider"></span></div>
                                        </div>
                                    </div>
                                    <div>
                                        <button type="button" @click="importGame(g)" :disabled="g.adding || g.imported" class="px-3 py-1.5 text-xs font-bold rounded-lg transition flex items-center gap-1" :class="g.imported ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow'">
                                            <i class="fa-solid" :class="g.imported ? 'fa-check' : 'fa-plus'"></i>
                                            <span x-text="g.imported ? 'Added' : (g.adding ? 'Adding...' : 'Add Game')"></span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 1: ADD MANUAL GAME -->
    <div x-show="createModalOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div class="bg-white dark:bg-slate-800 rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3 mb-4">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Add Manual Game</h3>
                <button @click="createModalOpen = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
            </div>

            <form action="{{ route('admin.games.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Game Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Gates of Olympus, Mega Joker" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Game Code (Backend Identifier) *</label>
                        <input type="text" name="game_code" required placeholder="e.g. PGS_126, JDB_001" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-amber-500 font-mono font-bold rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <span class="text-[10px] text-gray-400">Exact code sent in API launch request as gameCode</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Category *</label>
                        <select name="game_category_id" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name_en }} ({{ $cat->name_bn }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Software Provider</label>
                        <input type="text" name="provider" value="{{ (\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) . ' Gaming' }}" placeholder="e.g. Pragmatic, PG Soft" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Upload Game Image</label>
                        <input type="file" name="image_file" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-400 rounded-xl p-2.5">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Or Image URL</label>
                        <input type="text" name="thumbnail" placeholder="https://..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">RTP %</label>
                        <input type="number" step="0.1" name="rtp" value="96.5" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Volatility</label>
                        <select name="volatility" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Position / Serial Number</label>
                        <input type="number" min="0" name="sort_order" value="0" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-amber-500 font-mono font-bold rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <span class="text-[10px] text-gray-400">ইউজার প্যানেলে গেমের প্রদর্শনের ক্রম (Serial/Position)</span>
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 text-amber-400 rounded focus:ring-0">
                        <span class="text-xs font-bold text-gray-900 dark:text-white">Active Status</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_hot" value="1" class="w-4 h-4 text-rose-500 rounded focus:ring-0">
                        <span class="text-xs font-bold text-gray-900 dark:text-white">Hot Game</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="createModalOpen = false" class="px-4 py-2 bg-slate-700 text-white rounded-xl text-xs font-bold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 text-slate-950 font-bold rounded-xl text-xs">Create Game</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: EDIT GAME -->
    <div x-show="editModalOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" style="display: none;">
        <div class="bg-white dark:bg-slate-800 rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3 mb-4">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Game & Code</h3>
                <button @click="editModalOpen = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
            </div>

            <form :action="'{{ url('/admin/games') }}/' + editGame.id + '/update'" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Game Name *</label>
                        <input type="text" name="name" x-model="editGame.name" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Game Code (Backend Identifier) *</label>
                        <input type="text" name="game_code" x-model="editGame.game_code" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-amber-500 font-mono font-bold rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <span class="text-[10px] text-gray-400">Changing this code updates next launch request gameCode</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Category *</label>
                        <select name="game_category_id" x-model="editGame.game_category_id" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name_en }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Provider</label>
                        <input type="text" name="provider" x-model="editGame.provider" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Change Game Image</label>
                        <input type="file" name="image_file" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-400 rounded-xl p-2.5">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Or Image URL</label>
                        <input type="text" name="thumbnail" x-model="editGame.thumbnail" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Position / Serial Number (Sort Order)</label>
                        <input type="number" min="0" name="sort_order" x-model="editGame.sort_order" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-amber-500 font-mono font-bold rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <span class="text-[10px] text-gray-400">ছোট সংখ্যা ইউজার প্যানেলের Hot Games সেকশনে সবার আগে প্রদর্শিত হবে (১ম = 1, ২য় = 2, ৩য় = 3...)</span>
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" :checked="editGame.is_active" class="w-4 h-4 text-amber-400 rounded focus:ring-0">
                        <span class="text-xs font-bold text-gray-900 dark:text-white">Active Status</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_hot" value="1" :checked="editGame.is_hot" class="w-4 h-4 text-rose-500 rounded focus:ring-0">
                        <span class="text-xs font-bold text-rose-400">Hot Game</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 bg-slate-700 text-white rounded-xl text-xs font-bold">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 text-white font-bold rounded-xl text-xs shadow">Update Game</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Live Toast Notification -->
    <div x-show="toastVisible" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="fixed bottom-6 right-6 z-50 bg-slate-900/95 border border-amber-400/40 text-white text-xs font-bold px-4 py-3 rounded-2xl shadow-2xl flex items-center gap-2.5 backdrop-blur-md"
         style="display: none;">
        <i class="fa-solid fa-circle-check text-emerald-400 text-sm"></i>
        <span x-text="toastMessage"></span>
    </div>

</div>
@endsection

@push('scripts')
<script>
function gamesManagement() {
    return {
        createModalOpen: false, 
        editModalOpen: false, 
        apiConfigOpen: false,
        syncModalOpen: false,
        apiGameModalOpen: false,
        showSecret: false,
        selectedGames: [],
        selectAll: false,
        apiSearch: {
            brand_id: '',
            game_category_id: '',
            query: '',
            loading: false,
            results: [],
            searched: false,
            message: ''
        },
        toggleAll() {
            if (this.selectAll) {
                this.selectedGames = Array.from(document.querySelectorAll('.game-checkbox')).map(el => el.value);
            } else {
                this.selectedGames = [];
            }
        },
        updateSelectAllState() {
            const checkboxes = document.querySelectorAll('.game-checkbox');
            if (checkboxes.length > 0 && this.selectedGames.length === checkboxes.length) {
                this.selectAll = true;
            } else {
                this.selectAll = false;
            }
        },
        async performApiSearch(requireCategory = false) {
            if (requireCategory && !this.apiSearch.game_category_id) {
                alert('অনুগ্রহ করে আগে ক্যাটাগরি সিলেক্ট করুন!');
                return;
            }
            this.apiSearch.loading = true;
            this.apiSearch.searched = true;
            this.apiSearch.results = [];
            this.apiSearch.message = '';

            try {
                const formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('brand_id', this.apiSearch.brand_id || '');
                formData.append('query', this.apiSearch.query || '');

                const res = await fetch('{{ route('admin.games.search-api') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    this.apiSearch.results = (data.games || []).map(g => ({
                        ...g,
                        adding: false,
                        imported: !!g.already_added
                    }));
                    if (data.games.length === 0) {
                        this.apiSearch.message = 'কোন গেম পাওয়া যায়নি। সার্চ কিওয়ার্ড পরিবর্তন করে চেষ্টা করুন।';
                    }
                } else {
                    this.apiSearch.message = data.message || 'গেম সার্চ করতে ব্যর্থ হয়েছে।';
                }
            } catch (e) {
                this.apiSearch.message = 'ত্রুটি ঘটেছে: ' + e.message;
            } finally {
                this.apiSearch.loading = false;
            }
        },
        async importGame(game) {
            if (game.imported) {
                alert('এই গেমটি ইতিমধ্যেই সিস্টেমে যুক্ত করা আছে!');
                return;
            }
            if (!this.apiSearch.game_category_id) {
                alert('অনুগ্রহ করে ক্যাটাগরি সিলেক্ট করুন!');
                return;
            }
            game.adding = true;
            try {
                const formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('game_uid', game.game_uid || '');
                formData.append('name', game.name || '');
                formData.append('provider', game.provider || '');
                formData.append('thumbnail', game.logo || '');
                formData.append('brand_id', game.brand_id || '');
                formData.append('game_category_id', this.apiSearch.game_category_id);

                const res = await fetch('{{ route('admin.games.add-api-game') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    game.imported = true;
                    alert('গেম সফলভাবে যুক্ত করা হয়েছে: ' + game.name);
                } else if (data.already_exists) {
                    game.imported = true;
                    alert(data.message || 'এই গেমটি ইতিমধ্যেই সিস্টেমে যুক্ত করা আছে!');
                } else {
                    alert('ব্যর্থ হয়েছে: ' + (data.message || 'অজানা ত্রুটি'));
                }
            } catch (e) {
                alert('ত্রুটি: ' + e.message);
            } finally {
                game.adding = false;
            }
        },
        editGame: {
            id: null,
            name: '',
            game_code: '',
            game_category_id: '',
            provider: '',
            thumbnail: '',
            rtp: 96.5,
            volatility: 'Medium',
            min_bet: 10,
            max_bet: 50000,
            sort_order: 0,
            is_hot: false,
            is_featured: false,
            is_trending: false,
            is_active: true
        },
        toastVisible: false,
        toastMessage: '',
        savingOrder: false,
        showToast(msg) {
            this.toastMessage = msg;
            this.toastVisible = true;
            setTimeout(() => { this.toastVisible = false; }, 3000);
        },
        async saveSingleOrder(gameId, sortOrder) {
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('sort_order', sortOrder);

            try {
                const res = await fetch(`{{ url('/admin/games') }}/${gameId}/sort-order`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast(data.message || 'Position updated!');
                } else {
                    alert(data.message || 'Failed to update position');
                }
            } catch (e) {
                alert('Error: ' + e.message);
            }
        },
        async saveBulkOrder() {
            this.savingOrder = true;
            const inputs = document.querySelectorAll('.game-sort-input');
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            inputs.forEach(input => {
                formData.append(input.name, input.value);
            });

            try {
                const res = await fetch(`{{ route('admin.games.bulk-sort-order') }}`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast(data.message);
                    setTimeout(() => window.location.reload(), 700);
                } else {
                    alert(data.message || 'Failed to update positions');
                }
            } catch (e) {
                alert('Error: ' + e.message);
            } finally {
                this.savingOrder = false;
            }
        },
        async toggleGameHot(gameId) {
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');

            try {
                const res = await fetch(`{{ url('/admin/games') }}/${gameId}/hot`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                const data = await res.json();
                if (data.success) {
                    this.showToast(data.message);
                    const btn = document.getElementById(`hot_btn_${gameId}`);
                    if (btn) {
                        if (data.is_hot) {
                            btn.className = 'px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider transition flex items-center justify-center gap-1 mx-auto bg-rose-500/15 text-rose-500 border border-rose-500/30 hover:bg-rose-500 hover:text-white';
                            btn.innerHTML = '<i class="fa-solid fa-fire"></i><span>HOT</span>';
                        } else {
                            btn.className = 'px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider transition flex items-center justify-center gap-1 mx-auto bg-gray-100 dark:bg-slate-700 text-gray-400 border border-transparent hover:text-rose-400';
                            btn.innerHTML = '<i class="fa-solid fa-fire"></i><span>Set Hot</span>';
                        }
                    }
                    const sortInp = document.getElementById(`sort_order_${gameId}`);
                    if (sortInp && data.sort_order !== undefined) {
                        sortInp.value = data.sort_order;
                    }
                    if (window.location.search.includes('category_id=hot')) {
                        setTimeout(() => window.location.reload(), 600);
                    }
                }
            } catch (e) {
                alert('Error: ' + e.message);
            }
        },
        openEdit(game) {
            this.editGame = {
                id: game.id,
                name: game.name || '',
                game_code: game.game_code || game.game_uid || ('GAME_' + game.id),
                game_category_id: game.game_category_id || '',
                provider: game.provider || '',
                thumbnail: game.thumbnail || '',
                rtp: game.rtp || 96.5,
                volatility: game.volatility || 'Medium',
                min_bet: game.min_bet || 10,
                max_bet: game.max_bet || 50000,
                sort_order: game.sort_order ?? 0,
                is_hot: !!game.is_hot,
                is_featured: !!game.is_featured,
                is_trending: !!game.is_trending,
                is_active: !!game.is_active
            };
            this.editModalOpen = true;
        }
    };
}
</script>
@endpush
