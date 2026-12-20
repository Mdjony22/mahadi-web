@extends('layouts.admin')

@section('title', 'Provider Management')
@section('page_title', 'Game Providers Management')
@section('page_description', 'Manage gaming software studios, provider logos, category associations, and currency compatibility.')

@section('content')
<div x-data="{ createModalOpen: false, editModalOpen: false, editProvider: {} }">

    <!-- Stat Cards Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Total Providers</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-cubes"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Active Studios</span>
                <div class="text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['active'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">BDT Supported</span>
                <div class="text-2xl font-black text-amber-500 mt-1">{{ number_format($stats['currency_supported'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Disabled Studios</span>
                <div class="text-2xl font-black text-rose-500 mt-1">{{ number_format($stats['inactive'] ?? 0) }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-ban"></i>
            </div>
        </div>
    </div>

    <!-- Top Action Bar & Filter Controls -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search provider or Brand ID..." class="bg-white dark:bg-slate-800 text-xs px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">

            <select name="status" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs px-3 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>

            <select name="currency_supported" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs px-3 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white">
                <option value="">Currency Support</option>
                <option value="1" {{ request('currency_supported') === '1' ? 'selected' : '' }}>BDT Supported</option>
                <option value="0" {{ request('currency_supported') === '0' ? 'selected' : '' }}>Not Supported</option>
            </select>

            @if(request()->anyFilled(['search', 'status', 'currency_supported']))
                <a href="{{ route('admin.providers.index') }}" class="text-xs text-rose-500 hover:underline flex items-center gap-1">
                    <i class="fa-solid fa-xmark"></i> Clear Filters
                </a>
            @endif
        </form>

        <div class="flex items-center gap-3">
            <form action="{{ route('admin.providers.sync-api') }}" method="POST" onsubmit="return confirm('Sync all supported game providers from SoftAPI (World Casino API)?')">
                @csrf
                <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-amber-400 border border-amber-400/30 text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-sm">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>Sync SoftAPI</span>
                </button>
            </form>

            <button @click="createModalOpen = true" class="bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-md">
                <i class="fa-solid fa-plus"></i>
                <span>Add Provider</span>
            </button>
        </div>
    </div>

    <!-- Providers Data Table -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600 dark:text-slate-300">
                <thead class="bg-gray-50 dark:bg-slate-900/50 text-gray-700 dark:text-slate-400 uppercase font-black tracking-wider border-b border-gray-100 dark:border-slate-700/60">
                    <tr>
                        <th class="px-5 py-3.5">Logo</th>
                        <th class="px-5 py-3.5">Provider Name</th>
                        <th class="px-5 py-3.5">Brand ID</th>
                        <th class="px-5 py-3.5">Games</th>
                        <th class="px-5 py-3.5">Currency</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Order</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60">
                    @forelse($providers as $p)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-750 transition">
                            <td class="px-5 py-3">
                                <div class="w-16 h-10 rounded-lg bg-slate-900 border border-slate-700 flex items-center justify-center p-1 overflow-hidden">
                                    @if(!empty($p->logo))
                                        <img src="{{ $p->logo }}" alt="{{ $p->name }}" class="max-h-full max-w-full object-contain" onerror="this.src='/img/lak44-logo.png'">
                                    @else
                                        <i class="fa-solid fa-cubes text-gray-500"></i>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3 font-bold text-gray-900 dark:text-white">
                                {{ $p->name }}
                            </td>
                            <td class="px-5 py-3 font-mono text-amber-500 font-bold">
                                #{{ $p->brand_id }}
                            </td>

                            <td class="px-5 py-3">
                                <span class="font-bold text-cyan-400">{{ number_format($p->game_count ?? 0) }}</span>
                                <span class="text-[10px] text-gray-400">games</span>
                            </td>
                            <td class="px-5 py-3">
                                <form action="{{ route('admin.providers.toggle-currency', $p->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="cursor-pointer font-bold text-[11px] px-2.5 py-1 rounded-full {{ $p->currency_supported ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : 'bg-gray-500/15 text-gray-400 border border-gray-500/30' }}">
                                        {{ $p->currency_supported ? 'BDT Active' : 'Unsupported' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3">
                                <form action="{{ route('admin.providers.toggle-status', $p->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="cursor-pointer font-bold text-[11px] px-2.5 py-1 rounded-full {{ $p->is_active ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : 'bg-rose-500/15 text-rose-400 border border-rose-500/30' }}">
                                        {{ $p->is_active ? 'Active' : 'Disabled' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3 font-mono text-gray-400">
                                {{ $p->sort_order }}
                            </td>
                            <td class="px-5 py-3 text-right space-x-2">
                                <button @click="editProvider = {{ json_encode($p) }}; editModalOpen = true" class="p-2 rounded-lg bg-blue-500/10 text-blue-400 hover:bg-blue-500 hover:text-white transition" title="Edit Provider">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form action="{{ route('admin.providers.destroy', $p->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this provider?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 rounded-lg bg-rose-500/10 text-rose-400 hover:bg-rose-500 hover:text-white transition" title="Delete Provider">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-gray-400">
                                <div class="text-3xl mb-2">🏢</div>
                                <div class="font-bold text-gray-300">No game providers found</div>
                                <div class="text-xs text-gray-500 mt-1">Try changing filters or click "Sync SoftAPI" to import providers.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($providers->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-slate-700/60">
                {{ $providers->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: ADD NEW PROVIDER -->
    <div x-show="createModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div @click="createModalOpen = false" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-gray-100 dark:border-slate-700">
                <form action="{{ route('admin.providers.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="p-6">
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700/60 mb-5">
                            <h3 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                                <i class="fa-solid fa-plus-circle text-amber-400"></i> Add Game Provider
                            </h3>
                            <button type="button" @click="createModalOpen = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
                        </div>

                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Brand ID (Unique) *</label>
                                    <input type="text" name="brand_id" required placeholder="e.g. 140" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Provider Name *</label>
                                    <input type="text" name="name" required placeholder="e.g. JILI Gaming" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>



                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Logo URL</label>
                                <input type="url" name="logo" placeholder="https://cdn.example.com/logo.png" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Or Upload Logo Image</label>
                                <input type="file" name="logo_file" accept="image/*" class="w-full text-xs text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-400 file:text-slate-950 hover:file:bg-amber-500 cursor-pointer">
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Game Count</label>
                                    <input type="number" name="game_count" value="0" min="0" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Sort Order</label>
                                    <input type="number" name="sort_order" value="0" min="0" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>

                            <div class="flex items-center gap-6 pt-2">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="currency_supported" value="1" checked class="rounded text-amber-400 focus:ring-amber-400">
                                    <span class="text-xs font-bold text-gray-700 dark:text-slate-300">BDT Currency Supported</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" checked class="rounded text-amber-400 focus:ring-amber-400">
                                    <span class="text-xs font-bold text-gray-700 dark:text-slate-300">Active Studio</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-slate-900/60 px-6 py-4 flex justify-end gap-3 border-t border-gray-100 dark:border-slate-700/60">
                        <button type="button" @click="createModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 dark:text-slate-400 hover:text-white">Cancel</button>
                        <button type="submit" class="bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs px-5 py-2 rounded-xl transition">Create Provider</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: EDIT PROVIDER -->
    <div x-show="editModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div @click="editModalOpen = false" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-gray-100 dark:border-slate-700">
                <form :action="'/admin/providers/' + editProvider.id + '/update'" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="p-6">
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700/60 mb-5">
                            <h3 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                                <i class="fa-solid fa-pen-to-square text-amber-400"></i> Edit Game Provider
                            </h3>
                            <button type="button" @click="editModalOpen = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
                        </div>

                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Brand ID (Unique) *</label>
                                    <input type="text" name="brand_id" required :value="editProvider.brand_id" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Provider Name *</label>
                                    <input type="text" name="name" required :value="editProvider.name" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>



                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Logo URL</label>
                                <input type="url" name="logo" :value="editProvider.logo" placeholder="https://cdn.example.com/logo.png" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Change Logo File</label>
                                <input type="file" name="logo_file" accept="image/*" class="w-full text-xs text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-400 file:text-slate-950 hover:file:bg-amber-500 cursor-pointer">
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Game Count</label>
                                    <input type="number" name="game_count" :value="editProvider.game_count" min="0" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Sort Order</label>
                                    <input type="number" name="sort_order" :value="editProvider.sort_order" min="0" class="w-full bg-gray-50 dark:bg-slate-900 text-xs px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>

                            <div class="flex items-center gap-6 pt-2">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="currency_supported" value="1" :checked="editProvider.currency_supported" class="rounded text-amber-400 focus:ring-amber-400">
                                    <span class="text-xs font-bold text-gray-700 dark:text-slate-300">BDT Currency Supported</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_active" value="1" :checked="editProvider.is_active" class="rounded text-amber-400 focus:ring-amber-400">
                                    <span class="text-xs font-bold text-gray-700 dark:text-slate-300">Active Studio</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-slate-900/60 px-6 py-4 flex justify-end gap-3 border-t border-gray-100 dark:border-slate-700/60">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 dark:text-slate-400 hover:text-white">Cancel</button>
                        <button type="submit" class="bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs px-5 py-2 rounded-xl transition">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
