@extends('layouts.admin')

@section('title', 'Notice & Ticker Manager')
@section('page_title', 'Notice & Ticker Manager')
@section('page_description', 'Manage real-time scrolling announcements and notices displayed in the player dashboard (class="ticker-content").')

@section('content')
<div x-data="{ 
    previewBn: '{{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }}-এ স্বাগতম! সেরা গেমিং অভিজ্ঞতা, দ্রুততম ডিপোজিট ও ইনস্ট্যান্ট উইথড্র সুবিধা উপভোগ করুন।',
    previewEn: 'Welcome to {{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }}! Enjoy the best gaming experience, fastest deposits and instant withdrawals.',
    previewLang: 'bn',
    editModalOpen: false,
    editId: null,
    editBn: '',
    editEn: '',
    editActive: true,
    openEdit(id, bn, en, active) {
        this.editId = id;
        this.editBn = bn;
        this.editEn = en;
        this.editActive = active;
        this.editModalOpen = true;
    }
}" class="space-y-6">

    <!-- Stat Cards Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Total Notices</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['total'] ?? 0) }}</div>
                <div class="text-[11px] text-gray-500 font-medium mt-0.5">All created notices</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-bullhorn"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Active Live Tickers</span>
                <div class="text-2xl font-black text-emerald-500 mt-1">{{ number_format($stats['active'] ?? 0) }}</div>
                <div class="text-[11px] text-emerald-500 font-bold mt-0.5">Currently displaying to players</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Inactive Notices</span>
                <div class="text-2xl font-black text-rose-500 mt-1">{{ number_format($stats['inactive'] ?? 0) }}</div>
                <div class="text-[11px] text-gray-400 font-medium mt-0.5">Drafted / paused notices</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-circle-pause"></i>
            </div>
        </div>
    </div>

    <!-- Live Interactive Player Ticker Preview (class="ticker-content") -->
    <div class="bg-gradient-to-r from-slate-900 via-slate-850 to-slate-900 rounded-2xl p-5 border border-amber-400/30 shadow-lg">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
                <h3 class="text-sm font-bold text-amber-400 uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-satellite-dish"></i>
                    <span>Live Frontend Ticker Preview (class="ticker-content")</span>
                </h3>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="previewLang = 'bn'" :class="previewLang === 'bn' ? 'bg-amber-400 text-slate-950 font-bold' : 'bg-slate-800 text-gray-300'" class="px-2.5 py-1 text-xs rounded-lg transition">বাংলা</button>
                <button type="button" @click="previewLang = 'en'" :class="previewLang === 'en' ? 'bg-amber-400 text-slate-950 font-bold' : 'bg-slate-800 text-gray-300'" class="px-2.5 py-1 text-xs rounded-lg transition">English</button>
            </div>
        </div>

        <!-- Authentic Player Ticker Bar Simulation -->
        <div class="w-full bg-[#0a0e1a] border border-amber-400/40 rounded-xl p-2.5 flex items-center gap-3 overflow-hidden shadow-inner">
            <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-amber-400/10 text-amber-400 shrink-0">
                <i class="fa-solid fa-volume-high text-sm"></i>
            </div>
            <div class="overflow-hidden whitespace-nowrap flex-1 relative font-sans text-xs text-amber-100">
                <div class="inline-block animate-marquee whitespace-nowrap font-medium" style="animation: tickerScroll 25s linear infinite;">
                    <span x-text="previewLang === 'bn' ? (previewBn || 'কোনো নোটিশ পাওয়া যায়নি') : (previewEn || previewBn || 'No active notice')"></span>
                </div>
            </div>
            <span class="text-[10px] px-2 py-0.5 rounded bg-amber-400/20 text-amber-300 font-mono font-bold shrink-0">LIVE</span>
        </div>
    </div>

    <!-- Main Content Grid: Add Form & Existing Notices List -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Add Notice Form -->
        <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm h-fit">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1 flex items-center gap-2">
                <i class="fa-solid fa-plus-circle text-amber-500"></i>
                <span>Publish New Notice</span>
            </h3>
            <p class="text-xs text-gray-500 dark:text-slate-400 mb-5">Create a marquee ticker announcement for all players.</p>

            <form action="{{ route('admin.announcements.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Notice Text (Bangla) *</label>
                    <textarea name="text_bn" rows="3" required x-model="previewBn" placeholder="এখানে বাংলা অ্যানাউন্সমেন্ট লিখুন..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 resize-none"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Notice Text (English)</label>
                    <textarea name="text_en" rows="3" x-model="previewEn" placeholder="Enter English announcement text..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 resize-none"></textarea>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-400"></div>
                    </label>
                    <span class="text-xs font-semibold text-gray-700 dark:text-slate-300">Publish as Active Live Notice</span>
                </div>

                <button type="submit" class="w-full py-3 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl text-xs transition shadow-md flex items-center justify-center gap-2 mt-2">
                    <i class="fa-solid fa-bullhorn"></i>
                    <span>Publish Ticker Notice</span>
                </button>
            </form>
        </div>

        <!-- Notices List Table -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 border-b border-gray-100 dark:border-slate-700 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Notice & Announcement Ticker List</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">All scrolling announcements configured in the platform.</p>
                </div>
                <span class="px-3 py-1 bg-amber-400/10 text-amber-500 font-bold text-xs rounded-lg">{{ count($announcements) }} Records</span>
            </div>

            @if(count($announcements) > 0)
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-slate-900/50 text-gray-500 dark:text-slate-400 font-bold border-b border-gray-100 dark:border-slate-700">
                                <th class="py-3.5 px-4 w-12 text-center">#</th>
                                <th class="py-3.5 px-4">Notice Content (BN / EN)</th>
                                <th class="py-3.5 px-4 text-center w-28">Status</th>
                                <th class="py-3.5 px-4 text-center w-24">Date</th>
                                <th class="py-3.5 px-4 text-right w-32">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60">
                            @foreach($announcements as $ann)
                                <tr class="hover:bg-gray-50/80 dark:hover:bg-slate-750 transition-colors">
                                    <td class="py-3.5 px-4 text-center font-mono font-bold text-gray-400">{{ $ann->id }}</td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-gray-900 dark:text-white line-clamp-2">{{ $ann->text_bn }}</div>
                                        @if($ann->text_en && $ann->text_en !== $ann->text_bn)
                                            <div class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5 line-clamp-1 italic">{{ $ann->text_en }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <form action="{{ route('admin.announcements.toggle', $ann->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black cursor-pointer transition {{ $ann->is_active ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 hover:bg-emerald-500/20' : 'bg-gray-500/10 text-gray-400 border border-gray-500/20 hover:bg-gray-500/20' }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $ann->is_active ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                                                <span>{{ $ann->is_active ? 'ACTIVE' : 'INACTIVE' }}</span>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-mono text-[11px] text-gray-400">
                                        {{ $ann->created_at ? $ann->created_at->format('d M, Y') : 'N/A' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <!-- Edit Button -->
                                            <button type="button" 
                                                    @click="openEdit({{ $ann->id }}, '{{ addslashes($ann->text_bn) }}', '{{ addslashes($ann->text_en) }}', {{ $ann->is_active ? 'true' : 'false' }})" 
                                                    class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-500 hover:bg-blue-500/20 flex items-center justify-center transition" 
                                                    title="Edit Notice">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>

                                            <!-- Delete Button -->
                                            <form action="{{ route('admin.announcements.destroy', $ann->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this notice?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-8 h-8 rounded-lg bg-rose-500/10 text-rose-500 hover:bg-rose-500/20 flex items-center justify-center transition" title="Delete Notice">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-12 text-center flex-1 flex flex-col items-center justify-center">
                    <div class="w-16 h-16 rounded-2xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-2xl mb-3">
                        <i class="fa-solid fa-bullhorn"></i>
                    </div>
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white">No Ticker Notices Published Yet</h4>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-1 max-w-sm">Use the form on the left to create your first announcement ticker for players.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Edit Notice Modal -->
    <div x-show="editModalOpen" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm">
        <div @click.away="editModalOpen = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3">
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-amber-500"></i>
                    <span>Edit Notice / Announcement</span>
                </h3>
                <button type="button" @click="editModalOpen = false" class="w-8 h-8 rounded-lg bg-gray-100 dark:bg-slate-700 text-gray-500 dark:text-slate-400 hover:text-white flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="'{{ url('admin/announcements') }}/' + editId + '/update'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Notice Text (Bangla) *</label>
                    <textarea name="text_bn" rows="3" required x-model="editBn" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 resize-none"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Notice Text (English)</label>
                    <textarea name="text_en" rows="3" x-model="editEn" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400 resize-none"></textarea>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" :checked="editActive" class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-400"></div>
                    </label>
                    <span class="text-xs font-semibold text-gray-700 dark:text-slate-300">Notice is Active</span>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl text-xs transition shadow">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

</div>

<style>
@keyframes tickerScroll {
    0% { transform: translateX(100%); }
    100% { transform: translateX(-100%); }
}
</style>
@endsection
