@extends('layouts.admin')

@section('title', 'Promotion Management')

@section('content')
<div class="space-y-6" x-data="{ 
    createModal: false, 
    editModal: false, 
    editForm: {
        id: null,
        title_bn: '',
        title_en: '',
        desc_bn: '',
        desc_en: '',
        button_text_bn: 'অংশগ্রহণ করুন',
        button_text_en: 'Join Now',
        link_url: '/deposit',
        banner_url: '',
        sort_order: 0,
        is_active: 1
    },
    openEdit(promo) {
        this.editForm = {
            id: promo.id,
            title_bn: promo.title_bn || '',
            title_en: promo.title_en || '',
            desc_bn: promo.desc_bn || '',
            desc_en: promo.desc_en || '',
            button_text_bn: promo.button_text_bn || 'অংশগ্রহণ করুন',
            button_text_en: promo.button_text_en || 'Join Now',
            link_url: promo.link_url || '/deposit',
            banner_url: promo.banner_url || '',
            sort_order: promo.sort_order || 0,
            is_active: promo.is_active ? 1 : 0
        };
        this.editModal = true;
    }
}">

    <!-- Header & Action -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <svg class="w-7 h-7 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                Promotion Management
            </h1>
            <p class="text-xs text-slate-400 mt-1">Create, edit and manage promotional banners and reward campaigns displayed on the player portal.</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" @click="createModal = true" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 rounded-xl text-xs font-black transition flex items-center gap-2 shadow-lg shadow-amber-400/10">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Create New Promotion
            </button>
        </div>
    </div>

    <!-- Filter Tabs & Search Bar -->
    <div class="flex flex-col md:flex-row items-center justify-between gap-4 bg-slate-900/80 p-4 rounded-2xl border border-slate-800">
        <!-- Status Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto w-full md:w-auto pb-2 md:pb-0">
            <a href="{{ route('admin.promotions.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap {{ !request('status') ? 'bg-amber-400 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                All Campaigns ({{ $counts['all'] }})
            </a>
            <a href="{{ route('admin.promotions.index', ['status' => 'active']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request('status') === 'active' ? 'bg-emerald-500 text-slate-950 shadow-md' : 'text-emerald-400 hover:bg-emerald-500/10' }}">
                Active ({{ $counts['active'] }})
            </a>
            <a href="{{ route('admin.promotions.index', ['status' => 'inactive']) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap {{ request('status') === 'inactive' ? 'bg-rose-500 text-white shadow-md' : 'text-rose-400 hover:bg-rose-500/10' }}">
                Inactive ({{ $counts['inactive'] }})
            </a>
        </div>

        <!-- Search Form -->
        <form action="{{ route('admin.promotions.index') }}" method="GET" class="w-full md:w-72">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="relative">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search promotions..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-amber-400">
                <button type="submit" class="absolute right-3 top-2.5 text-slate-400 hover:text-white">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </button>
            </div>
        </form>
    </div>

    <!-- Promotions List Table -->
    <div class="bg-slate-900/80 rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-950 text-slate-400 uppercase font-black tracking-wider text-[10px] border-b border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4">Banner</th>
                        <th class="py-3.5 px-4">Promotion Title</th>
                        <th class="py-3.5 px-4">Description</th>
                        <th class="py-3.5 px-4">CTA Button & Link</th>
                        <th class="py-3.5 px-4">Order</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($promotions as $promo)
                    <tr class="hover:bg-slate-800/30 transition">
                        <td class="py-3.5 px-4">
                            <div class="w-24 h-14 rounded-xl overflow-hidden bg-slate-950 border border-slate-800 flex items-center justify-center">
                                <img src="{{ asset($promo->banner_url) }}" alt="{{ $promo->title_en }}" class="w-full h-full object-cover" onerror="this.src='/assets/images/promo-default.jpg'">
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-white text-sm">{{ $promo->title_bn }}</div>
                            <div class="text-[11px] text-amber-400">{{ $promo->title_en }}</div>
                        </td>
                        <td class="py-3.5 px-4 max-w-xs">
                            <div class="text-slate-300 line-clamp-2">{{ $promo->desc_bn ?: $promo->desc_en }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-semibold text-white">{{ $promo->button_text_bn }} / {{ $promo->button_text_en }}</div>
                            <div class="text-[10px] text-slate-500 font-mono truncate max-w-[150px]">{{ $promo->link_url }}</div>
                        </td>
                        <td class="py-3.5 px-4 font-mono font-bold text-slate-400">
                            #{{ $promo->sort_order }}
                        </td>
                        <td class="py-3.5 px-4">
                            <form action="{{ route('admin.promotions.toggle', $promo->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-black transition {{ $promo->is_active ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 hover:bg-emerald-500/30' : 'bg-slate-800 text-slate-400 border border-slate-700 hover:bg-slate-700' }}">
                                    {{ $promo->is_active ? 'ACTIVE' : 'INACTIVE' }}
                                </button>
                            </form>
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" 
                                    @click="openEdit({{ json_encode($promo) }})"
                                    class="px-2.5 py-1 bg-amber-400/10 hover:bg-amber-400 text-amber-300 hover:text-slate-950 font-bold text-xs rounded-lg border border-amber-400/30 transition flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    Edit
                                </button>

                                <form action="{{ route('admin.promotions.destroy', $promo->id) }}" method="POST" onsubmit="return confirm('Delete this promotion?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-500/10 hover:bg-rose-500 text-rose-400 hover:text-white font-bold text-xs rounded-lg border border-rose-500/30 transition flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-500">
                            <div class="text-sm">No promotions found. Create your first promotional banner!</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($promotions->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $promotions->links() }}
        </div>
        @endif
    </div>

    <!-- Create Promotion Modal -->
    <div x-cloak x-show="createModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm overflow-y-auto">
        <div @click.away="createModal = false" class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-2xl shadow-2xl space-y-4 my-8">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-lg font-black text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Create New Promotion Campaign
                </h3>
                <button type="button" @click="createModal = false" class="text-slate-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('admin.promotions.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Title (Bangla) <span class="text-rose-400">*</span></label>
                        <input type="text" name="title_bn" required placeholder="e.g. ১০০% প্রথম ডিপোজিট বোনাস" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Title (English)</label>
                        <input type="text" name="title_en" placeholder="e.g. 100% First Deposit Bonus" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Description (Bangla)</label>
                        <textarea name="desc_bn" rows="2" placeholder="প্রমোশনের শর্তাবলী ও বিবরণ লিখুন..." class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Description (English)</label>
                        <textarea name="desc_en" rows="2" placeholder="Enter promotion details..." class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400"></textarea>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Button Text (BN)</label>
                        <input type="text" name="button_text_bn" value="অংশগ্রহণ করুন" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Button Text (EN)</label>
                        <input type="text" name="button_text_en" value="Join Now" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Target Link URL</label>
                        <input type="text" name="link_url" value="/deposit" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Banner Image File</label>
                        <input type="file" name="banner_image" accept="image/*" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2 text-xs text-slate-400 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-400 file:text-slate-950 hover:file:bg-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Or Banner Image URL</label>
                        <input type="text" name="banner_url" placeholder="/assets/images/promo1.jpg" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Display Sort Order</label>
                        <input type="number" name="sort_order" value="0" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div class="flex items-center pt-6">
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-300">
                            <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 rounded text-amber-400 bg-slate-950 border-slate-800 focus:ring-0">
                            Active Immediately
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="createModal = false" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-black rounded-xl shadow transition">
                        Create Promotion
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Promotion Modal -->
    <div x-cloak x-show="editModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm overflow-y-auto">
        <div @click.away="editModal = false" class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-2xl shadow-2xl space-y-4 my-8">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-lg font-black text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Edit Promotion Campaign
                </h3>
                <button type="button" @click="editModal = false" class="text-slate-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form :action="'/admin/promotions/' + editForm.id + '/update'" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Title (Bangla) <span class="text-rose-400">*</span></label>
                        <input type="text" name="title_bn" x-model="editForm.title_bn" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Title (English)</label>
                        <input type="text" name="title_en" x-model="editForm.title_en" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Description (Bangla)</label>
                        <textarea name="desc_bn" x-model="editForm.desc_bn" rows="2" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Description (English)</label>
                        <textarea name="desc_en" x-model="editForm.desc_en" rows="2" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400"></textarea>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Button Text (BN)</label>
                        <input type="text" name="button_text_bn" x-model="editForm.button_text_bn" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Button Text (EN)</label>
                        <input type="text" name="button_text_en" x-model="editForm.button_text_en" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Target Link URL</label>
                        <input type="text" name="link_url" x-model="editForm.link_url" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Replace Banner Image</label>
                        <input type="file" name="banner_image" accept="image/*" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2 text-xs text-slate-400 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-400 file:text-slate-950 hover:file:bg-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Or Banner Image URL</label>
                        <input type="text" name="banner_url" x-model="editForm.banner_url" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Display Sort Order</label>
                        <input type="number" name="sort_order" x-model="editForm.sort_order" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-xs text-white focus:outline-none focus:border-amber-400">
                    </div>
                    <div class="flex items-center pt-6">
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-300">
                            <input type="checkbox" name="is_active" value="1" :checked="Boolean(editForm.is_active)" class="w-4 h-4 rounded text-amber-400 bg-slate-950 border-slate-800 focus:ring-0">
                            Active Campaign
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="editModal = false" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 text-xs font-black rounded-xl shadow transition">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
