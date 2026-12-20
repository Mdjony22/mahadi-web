@extends('layouts.admin')

@section('title', 'Sliders & Banners Management')
@section('page_title', 'Sliders & Banners Manager')
@section('page_description', 'Manage Dashboard Image Sliders (Module 1), Sidebar Promotional Banners (Module 2), and Homepage Footer-Above Banner Slider (Module 3).')

@section('content')
<div x-data="{ activeTab: 'hero' }" class="space-y-6">

    <!-- Stat Cards Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Dashboard Sliders (Module 1)</span>
                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ number_format($stats['hero_total'] ?? 0) }}</div>
                <div class="text-[11px] text-emerald-500 font-bold mt-0.5">{{ $stats['hero_active'] ?? 0 }} Active Slides</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-images"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Sidebar Banners (Module 2)</span>
                <div class="text-2xl font-black text-blue-500 mt-1">{{ number_format($stats['sidebar_total'] ?? 0) }}</div>
                <div class="text-[11px] text-emerald-500 font-bold mt-0.5">{{ $stats['sidebar_active'] ?? 0 }} Active Banners</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-note-sticky"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Footer Sliders (Module 3)</span>
                <div class="text-2xl font-black text-purple-500 mt-1">{{ number_format($stats['footer_total'] ?? 0) }}</div>
                <div class="text-[11px] text-emerald-500 font-bold mt-0.5">{{ $stats['footer_active'] ?? 0 }} Active Carousel Slides</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-xl font-bold">
                <i class="fa-solid fa-sliders"></i>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex flex-wrap gap-2 border-b border-gray-200 dark:border-slate-700 pb-4">
        <button @click="activeTab = 'hero'" 
                :class="activeTab === 'hero' ? 'bg-amber-400 text-slate-950 font-bold shadow' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700'"
                class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2">
            <i class="fa-solid fa-mobile-screen text-amber-500"></i>
            <span>Dashboard Image Slider (Module 1)</span>
            <span class="px-2 py-0.5 text-xs bg-slate-900/10 dark:bg-white/10 rounded-full">{{ count($sliders) }}</span>
        </button>

        <button @click="activeTab = 'sidebar'" 
                :class="activeTab === 'sidebar' ? 'bg-amber-400 text-slate-950 font-bold shadow' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700'"
                class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2">
            <i class="fa-solid fa-note-sticky text-blue-500"></i>
            <span>Sidebar Promotional Banners (Module 2)</span>
            <span class="px-2 py-0.5 text-xs bg-slate-900/10 dark:bg-white/10 rounded-full">{{ count($sidebarBanners) }}</span>
        </button>

        <button @click="activeTab = 'footer'" 
                :class="activeTab === 'footer' ? 'bg-amber-400 text-slate-950 font-bold shadow' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700'"
                class="px-5 py-2.5 rounded-xl text-sm font-semibold transition flex items-center gap-2">
            <i class="fa-solid fa-sliders text-purple-500"></i>
            <span>Footer-Above Banner Slider (Module 3)</span>
            <span class="px-2 py-0.5 text-xs bg-slate-900/10 dark:bg-white/10 rounded-full">{{ count($footerSliders) }}</span>
        </button>
    </div>

    <!-- TAB 1: HERO IMAGE SLIDERS (MODULE 1) -->
    <div x-show="activeTab === 'hero'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Add Slide Form -->
            <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-plus text-amber-500"></i>
                    <span>Add Dashboard Image Slide</span>
                </h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mb-5">Upload or link images for the top dashboard hero slider carousel.</p>

                <form action="{{ route('admin.sliders.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Slide Title (Bangla) *</label>
                        <input type="text" name="title_bn" placeholder="যেমন: ১০০% মেগা বোনাস" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Slide Title (English)</label>
                        <input type="text" name="title_en" placeholder="e.g. 100% Welcome Cashback" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Subtitle (Bangla)</label>
                        <input type="text" name="sub_bn" placeholder="যেমন: প্রথম ডিপোজিটে ক্যাশব্যাক" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Upload Image File</label>
                        <input type="file" name="image_file" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-700 dark:text-slate-300 focus:ring-2 focus:ring-amber-400">
                        <div class="text-[11px] text-gray-400 mt-1">Recommended: 1200x480px WebP, JPG, PNG</div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Or Direct Image URL</label>
                        <input type="url" name="image_url" placeholder="https://..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Target Link URL</label>
                            <input type="text" name="link_url" placeholder="/promotions" value="/promotions" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Sort Order</label>
                            <input type="number" name="sort_order" value="1" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl shadow text-xs transition">
                        ADD SLIDER IMAGE
                    </button>
                </form>
            </div>

            <!-- Slide List Grid -->
            <div class="lg:col-span-2 space-y-4">
                <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Active Dashboard Sliders ({{ count($sliders) }})</h3>
                        <span class="text-xs text-emerald-500 font-semibold">Live on Homepage</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @forelse($sliders as $slide)
                            <div class="border border-gray-200 dark:border-slate-700 rounded-2xl overflow-hidden bg-gray-50 dark:bg-slate-900/70 shadow-sm flex flex-col justify-between">
                                <div>
                                    <div class="relative h-36 bg-slate-950 overflow-hidden">
                                        <img src="{{ asset($slide->image_url) }}" alt="{{ $slide->title_en }}" class="w-full h-full object-cover">
                                        <div class="absolute top-2 right-2 flex items-center gap-1">
                                            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $slide->is_active ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white' }}">
                                                {{ $slide->is_active ? 'Active' : 'Disabled' }}
                                            </span>
                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-slate-900/80 text-amber-400 rounded-full">
                                                #{{ $slide->sort_order }}
                                            </span>
                                        </div>
                                        <div class="absolute bottom-0 inset-x-0 bg-gradient-to-t from-black/80 to-transparent p-3">
                                            <div class="text-xs font-bold text-white leading-tight">{{ $slide->title_bn }}</div>
                                            <div class="text-[11px] text-amber-300">{{ $slide->title_en }}</div>
                                        </div>
                                    </div>
                                    <div class="p-3 text-xs text-gray-600 dark:text-slate-400">
                                        <div><span class="font-bold text-gray-800 dark:text-slate-200">Sub:</span> {{ $slide->sub_bn ?: 'None' }}</div>
                                        <div class="truncate text-[11px] text-gray-500 mt-1"><span class="font-bold text-gray-800 dark:text-slate-200">Link:</span> {{ $slide->link_url ?: '#' }}</div>
                                    </div>
                                </div>

                                <div class="p-3 border-t border-gray-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-between gap-2">
                                    <form action="{{ route('admin.sliders.toggle', $slide->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $slide->is_active ? 'bg-amber-400/10 text-amber-500 hover:bg-amber-400/20' : 'bg-emerald-500/10 text-emerald-500 hover:bg-emerald-500/20' }}">
                                            {{ $slide->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>

                                    <div class="flex items-center gap-2">
                                        <!-- Edit Modal Trigger -->
                                        <button @click="$dispatch('open-edit-slider-{{ $slide->id }}')" class="px-3 py-1.5 bg-blue-500/10 text-blue-500 hover:bg-blue-500/20 rounded-lg text-xs font-semibold">
                                            Edit
                                        </button>

                                        <form action="{{ route('admin.sliders.destroy', $slide->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this slider?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 bg-rose-500/10 text-rose-500 hover:bg-rose-500/20 rounded-lg text-xs font-semibold">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Edit Modal for Slide -->
                            <div x-data="{ open: false }" @open-edit-slider-{{ $slide->id }}.window="open = true" x-show="open" x-cloak class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
                                <div @click.away="open = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl space-y-4">
                                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3">
                                        <h4 class="font-bold text-gray-900 dark:text-white">Edit Dashboard Slide #{{ $slide->id }}</h4>
                                        <button @click="open = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
                                    </div>
                                    <form action="{{ route('admin.sliders.update', $slide->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Title (Bangla)</label>
                                            <input type="text" name="title_bn" value="{{ $slide->title_bn }}" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Title (English)</label>
                                            <input type="text" name="title_en" value="{{ $slide->title_en }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Subtitle (Bangla)</label>
                                            <input type="text" name="sub_bn" value="{{ $slide->sub_bn }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Change Image (Upload)</label>
                                            <input type="file" name="image_file" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Or Image URL</label>
                                            <input type="url" name="image_url" value="{{ $slide->image_url }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                        </div>
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold mb-1">Link URL</label>
                                                <input type="text" name="link_url" value="{{ $slide->link_url }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold mb-1">Sort Order</label>
                                                <input type="number" name="sort_order" value="{{ $slide->sort_order }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                            </div>
                                        </div>
                                        <div class="flex justify-end gap-2 pt-3">
                                            <button type="button" @click="open = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-semibold rounded-xl">Cancel</button>
                                            <button type="submit" class="px-4 py-2 bg-amber-400 text-slate-950 text-xs font-bold rounded-xl shadow">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-2 py-10 text-center text-gray-400 text-xs">
                                No dashboard image sliders added yet. Use the form on the left to add one!
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: SIDEBAR PROMOTIONAL BANNERS (MODULE 2) -->
    <div x-show="activeTab === 'sidebar'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Add Sidebar Banner Form -->
            <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-plus text-amber-500"></i>
                    <span>Add Sidebar Promotional Banner</span>
                </h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mb-5">Manage the promotional banners inside the mobile sidebar menu.</p>

                <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="type" value="sidebar">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Banner Title</label>
                        <input type="text" name="title" placeholder="e.g. VIP Club Rewards" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Upload Banner Image</label>
                        <input type="file" name="image_file" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs text-gray-700 dark:text-slate-300">
                        <div class="text-[11px] text-gray-400 mt-1">Recommended: 260x65px WebP, JPG, PNG</div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Or Direct Image URL</label>
                        <input type="url" name="image_url" placeholder="https://..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Target Click URL</label>
                            <input type="text" name="target_url" placeholder="/promotions" value="/promotions" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Sort Order</label>
                            <input type="number" name="sort_order" value="1" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl shadow text-xs transition">
                        ADD SIDEBAR BANNER
                    </button>
                </form>
            </div>

            <!-- Sidebar Banners List -->
            <div class="lg:col-span-2 space-y-4">
                <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Active Sidebar Banners ({{ count($sidebarBanners) }})</h3>
                        <span class="text-xs text-emerald-500 font-semibold">Rendered in Sidebar Menu</span>
                    </div>

                    <div class="space-y-3">
                        @forelse($sidebarBanners as $banner)
                            <div class="border border-gray-200 dark:border-slate-700 rounded-xl p-3 bg-gray-50 dark:bg-slate-900 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    <div class="w-32 h-14 bg-slate-950 rounded-lg overflow-hidden border border-gray-300 dark:border-slate-700 flex-shrink-0">
                                        <img src="{{ asset($banner->image_url) }}" alt="{{ $banner->title }}" class="w-full h-full object-cover">
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-xs text-gray-900 dark:text-white truncate">{{ $banner->title }}</div>
                                        <div class="text-[11px] text-gray-500 truncate">Target: {{ $banner->target_url }}</div>
                                        <div class="text-[10px] text-amber-500 font-semibold mt-0.5">Order: #{{ $banner->sort_order }}</div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button @click="$dispatch('open-edit-banner-{{ $banner->id }}')" class="px-2.5 py-1.5 bg-blue-500/10 text-blue-500 hover:bg-blue-500/20 rounded-lg text-xs font-semibold">
                                        Edit
                                    </button>

                                    <form action="{{ route('admin.banners.toggle', $banner->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold {{ $banner->is_active ? 'bg-emerald-500/10 text-emerald-500' : 'bg-red-500/10 text-red-500' }}">
                                            {{ $banner->is_active ? 'Active' : 'Hidden' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.banners.destroy', $banner->id) }}" method="POST" onsubmit="return confirm('Delete this sidebar banner?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 bg-rose-500/10 text-rose-500 hover:bg-rose-500/20 rounded-lg text-xs font-semibold">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Edit Sidebar Banner Modal -->
                            <div x-data="{ open: false }" @open-edit-banner-{{ $banner->id }}.window="open = true" x-show="open" x-cloak class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
                                <div @click.away="open = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl space-y-4">
                                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3">
                                        <h4 class="font-bold text-gray-900 dark:text-white">Edit Sidebar Banner #{{ $banner->id }}</h4>
                                        <button @click="open = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
                                    </div>
                                    <form action="{{ route('admin.banners.update', $banner->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Banner Title</label>
                                            <input type="text" name="title" value="{{ $banner->title }}" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Change Image (Upload)</label>
                                            <input type="file" name="image_file" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Or Image URL</label>
                                            <input type="url" name="image_url" value="{{ $banner->image_url }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                        </div>
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold mb-1">Target Click URL</label>
                                                <input type="text" name="target_url" value="{{ $banner->target_url }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold mb-1">Sort Order</label>
                                                <input type="number" name="sort_order" value="{{ $banner->sort_order }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                            </div>
                                        </div>
                                        <div class="flex justify-end gap-2 pt-3">
                                            <button type="button" @click="open = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-semibold rounded-xl">Cancel</button>
                                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-xs font-bold rounded-xl shadow">Update Banner</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-gray-400 text-xs">No sidebar banners configured yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 3: HOMEPAGE FOOTER-ABOVE BANNER SLIDER (MODULE 3) -->
    <div x-show="activeTab === 'footer'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Add Footer Slider Form -->
            <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-plus text-amber-500"></i>
                    <span>Add Footer-Above Slider Slide</span>
                </h3>
                <p class="text-xs text-gray-500 dark:text-slate-400 mb-5">Manage slides for the rotating interactive slider located above the footer/bottom nav.</p>

                <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="type" value="footer_slider">

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Banner Title</label>
                        <input type="text" name="title" placeholder="e.g. Refer & Earn Bonus" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs text-gray-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Upload Banner Image</label>
                        <input type="file" name="image_file" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                        <div class="text-[11px] text-gray-400 mt-1">Recommended: 800x250px WebP, JPG, PNG</div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Or Direct Image URL</label>
                        <input type="url" name="image_url" placeholder="https://..." class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Target Click URL</label>
                            <input type="text" name="target_url" placeholder="/register" value="/register" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1">Sort Order</label>
                            <input type="number" name="sort_order" value="1" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-3 text-xs">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-xl shadow text-xs transition">
                        ADD FOOTER SLIDER SLIDE
                    </button>
                </form>
            </div>

            <!-- Footer Slider List -->
            <div class="lg:col-span-2 space-y-4">
                <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-gray-100 dark:border-slate-700 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Active Footer-Above Slider Slides ({{ count($footerSliders) }})</h3>
                        <span class="text-xs text-emerald-500 font-semibold">Carousel above Homepage Footer</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @forelse($footerSliders as $fSlide)
                            <div class="border border-gray-200 dark:border-slate-700 rounded-2xl overflow-hidden bg-gray-50 dark:bg-slate-900 shadow-sm flex flex-col justify-between">
                                <div>
                                    <div class="relative h-32 bg-slate-950 overflow-hidden">
                                        <img src="{{ asset($fSlide->image_url) }}" alt="{{ $fSlide->title }}" class="w-full h-full object-cover">
                                        <div class="absolute top-2 right-2 flex items-center gap-1">
                                            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $fSlide->is_active ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white' }}">
                                                {{ $fSlide->is_active ? 'Active' : 'Disabled' }}
                                            </span>
                                            <span class="px-2 py-0.5 text-[10px] font-bold bg-slate-900/80 text-amber-400 rounded-full">
                                                #{{ $fSlide->sort_order }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="p-3">
                                        <div class="font-bold text-xs text-gray-900 dark:text-white truncate">{{ $fSlide->title }}</div>
                                        <div class="text-[11px] text-gray-500 truncate mt-0.5">Target: {{ $fSlide->target_url }}</div>
                                    </div>
                                </div>

                                <div class="p-3 border-t border-gray-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-between gap-2">
                                    <button @click="$dispatch('open-edit-banner-{{ $fSlide->id }}')" class="px-3 py-1.5 bg-blue-500/10 text-blue-500 hover:bg-blue-500/20 rounded-lg text-xs font-semibold">
                                        Edit
                                    </button>

                                    <form action="{{ route('admin.banners.toggle', $fSlide->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $fSlide->is_active ? 'bg-amber-400/10 text-amber-500' : 'bg-emerald-500/10 text-emerald-500' }}">
                                            {{ $fSlide->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.banners.destroy', $fSlide->id) }}" method="POST" onsubmit="return confirm('Delete this slide?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-500/10 text-rose-500 hover:bg-rose-500/20 rounded-lg text-xs font-semibold">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Edit Footer Banner Modal -->
                            <div x-data="{ open: false }" @open-edit-banner-{{ $fSlide->id }}.window="open = true" x-show="open" x-cloak class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
                                <div @click.away="open = false" class="bg-white dark:bg-slate-800 rounded-2xl max-w-lg w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl space-y-4">
                                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-slate-700 pb-3">
                                        <h4 class="font-bold text-gray-900 dark:text-white">Edit Footer Slide #{{ $fSlide->id }}</h4>
                                        <button @click="open = false" class="text-gray-400 hover:text-white text-lg">&times;</button>
                                    </div>
                                    <form action="{{ route('admin.banners.update', $fSlide->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Banner Title</label>
                                            <input type="text" name="title" value="{{ $fSlide->title }}" required class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Change Image (Upload)</label>
                                            <input type="file" name="image_file" accept="image/*" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-1">Or Image URL</label>
                                            <input type="url" name="image_url" value="{{ $fSlide->image_url }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                        </div>
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold mb-1">Target Click URL</label>
                                                <input type="text" name="target_url" value="{{ $fSlide->target_url }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold mb-1">Sort Order</label>
                                                <input type="number" name="sort_order" value="{{ $fSlide->sort_order }}" class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-xl p-2.5 text-xs">
                                            </div>
                                        </div>
                                        <div class="flex justify-end gap-2 pt-3">
                                            <button type="button" @click="open = false" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-semibold rounded-xl">Cancel</button>
                                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-xs font-bold rounded-xl shadow">Update Banner</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-2 py-8 text-center text-gray-400 text-xs">No footer-above slider slides configured yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
