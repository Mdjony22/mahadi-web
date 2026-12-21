@extends('layouts.admin')

@section('title', 'System Settings & Branding')
@section('page_title', 'System Settings & Platform Configuration')
@section('page_description', 'Configure branding, appearance, mobile apps, commissions, deposit rules, bonuses, notifications, and security.')

@section('content')
@php
    $defaultTab = request('tab', 'branding');
@endphp

<div class="max-w-7xl mx-auto space-y-6" x-data="{
    activeTab: '{{ $defaultTab }}',
    setTab(tab) {
        this.activeTab = tab;
        const url = new URL(window.location);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url);
    },
    // Visual Branding Previews
    siteLogoPreview: '{{ !empty($settings['site_logo']) ? asset(ltrim($settings['site_logo'], '/')) : '' }}',
    adminLogoPreview: '{{ !empty($settings['admin_logo']) ? asset(ltrim($settings['admin_logo'], '/')) : '' }}',
    faviconPreview: '{{ !empty($settings['favicon']) ? asset(ltrim($settings['favicon'], '/')) : (!empty($settings['site_favicon']) ? asset(ltrim($settings['site_favicon'], '/')) : '') }}',
    previewFile(event, key) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (e) => { this[key] = e.target.result; };
            reader.readAsDataURL(file);
        }
    },
    // Theme Interactive Colors
    primary: '{{ $settings['theme_primary_color'] ?? '#ffd700' }}',
    secondary: '{{ $settings['theme_secondary_color'] ?? '#ff8008' }}',
    bg: '{{ $settings['theme_bg_color'] ?? '#070b18' }}',
    surface: '{{ $settings['theme_surface_color'] ?? '#0f172a' }}',
    text: '{{ $settings['theme_text_color'] ?? '#f8fafc' }}',
    muted: '{{ $settings['theme_muted_color'] ?? '#94a3b8' }}',
    border: '{{ $settings['theme_border_color'] ?? '#334155' }}',
    accent: '{{ $settings['theme_accent_color'] ?? '#00ffcc' }}',
    defaultMode: '{{ $settings['theme_default_mode'] ?? 'default' }}',
    siteName: '{{ $settings['site_name'] ?? config('app.name', 'Lak44') }}',
    applyPreset(p, s, b, sf, t, m, bd, a) {
        this.primary = p;
        this.secondary = s;
        this.bg = b;
        this.surface = sf;
        this.text = t;
        this.muted = m;
        this.border = bd;
        this.accent = a;
    }
}">

    <!-- Alert Banners -->
    @if(session('success'))
    <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-2xl flex items-center justify-between gap-3 shadow-sm transition">
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-xl shrink-0"></i>
            <span class="font-bold text-sm leading-relaxed">{{ session('success') }}</span>
        </div>
        <button type="button" @click="$el.parentElement.remove()" class="text-emerald-400/70 hover:text-emerald-400 text-sm">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-400 rounded-2xl flex items-center justify-between gap-3 shadow-sm transition">
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-circle-exclamation text-xl shrink-0"></i>
            <span class="font-bold text-sm leading-relaxed">{{ session('error') }}</span>
        </div>
        <button type="button" @click="$el.parentElement.remove()" class="text-rose-400/70 hover:text-rose-400 text-sm">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    <!-- Top Master Form -->
    <form id="settingsForm" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="active_tab" :value="activeTab">

        <!-- Top Header & Actions Bar -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-4 sm:p-6 mb-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-500 text-slate-950 flex items-center justify-center text-xl font-black shadow-lg shadow-amber-400/20 shrink-0">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-lg font-black text-gray-900 dark:text-white">Platform Control Center</h2>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-400/10 text-amber-500 border border-amber-400/20 uppercase">
                                v2.5 Live
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                            Manage all core system configurations, design tokens, integrations, and automation rules.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 font-black text-xs rounded-xl shadow-lg shadow-amber-400/20 hover:shadow-amber-400/30 transition flex items-center gap-2 cursor-pointer active:scale-95">
                        <i class="fa-solid fa-floppy-disk text-sm"></i>
                        <span>Save All Changes</span>
                    </button>
                </div>
            </div>

            <!-- Tab Pills Navigation Bar -->
            <div class="mt-6 pt-5 border-t border-gray-100 dark:border-slate-700/60 overflow-x-auto scrollbar-thin">
                <nav class="flex items-center gap-1.5 min-w-max pb-1">
                    <!-- Tab 1: Branding -->
                    <button type="button" @click="setTab('branding')"
                        :class="activeTab === 'branding' 
                            ? 'bg-amber-400 text-slate-950 font-black shadow-md shadow-amber-400/20' 
                            : 'bg-gray-100 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-palette text-sm"></i>
                        <span>Branding & Logos</span>
                    </button>

                    <!-- Tab 2: Theme & Appearance -->
                    <button type="button" @click="setTab('theme')"
                        :class="activeTab === 'theme' 
                            ? 'bg-amber-400 text-slate-950 font-black shadow-md shadow-amber-400/20' 
                            : 'bg-gray-100 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-wand-magic-sparkles text-sm"></i>
                        <span>Theme & Styling</span>
                    </button>

                    <!-- Tab 3: Apps & Support -->
                    <button type="button" @click="setTab('apps')"
                        :class="activeTab === 'apps' 
                            ? 'bg-amber-400 text-slate-950 font-black shadow-md shadow-amber-400/20' 
                            : 'bg-gray-100 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-mobile-screen text-sm"></i>
                        <span>Apps & Support</span>
                    </button>

                    <!-- Tab 4: Agent & Commissions -->
                    <button type="button" @click="setTab('commissions')"
                        :class="activeTab === 'commissions' 
                            ? 'bg-amber-400 text-slate-950 font-black shadow-md shadow-amber-400/20' 
                            : 'bg-gray-100 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-handshake text-sm"></i>
                        <span>Agent & Commissions</span>
                    </button>

                    <!-- Tab 5: Deposit & Wagering -->
                    <button type="button" @click="setTab('deposit')"
                        :class="activeTab === 'deposit' 
                            ? 'bg-amber-400 text-slate-950 font-black shadow-md shadow-amber-400/20' 
                            : 'bg-gray-100 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-coins text-sm"></i>
                        <span>Deposit & Wagering</span>
                    </button>

                    <!-- Tab 6: Bonuses & Rewards -->
                    <button type="button" @click="setTab('bonuses')"
                        :class="activeTab === 'bonuses' 
                            ? 'bg-amber-400 text-slate-950 font-black shadow-md shadow-amber-400/20' 
                            : 'bg-gray-100 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-gift text-sm"></i>
                        <span>Bonuses & Rewards</span>
                    </button>

                    <!-- Tab 7: Notifications & Alerts -->
                    <button type="button" @click="setTab('alerts')"
                        :class="activeTab === 'alerts' 
                            ? 'bg-amber-400 text-slate-950 font-black shadow-md shadow-amber-400/20' 
                            : 'bg-gray-100 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-bell text-sm"></i>
                        <span>Notifications & Alerts</span>
                    </button>

                    <!-- Tab 8: SMS Gateway -->
                    <button type="button" @click="setTab('sms')"
                        :class="activeTab === 'sms' 
                            ? 'bg-amber-400 text-slate-950 font-black shadow-md shadow-amber-400/20' 
                            : 'bg-gray-100 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-comment-sms text-sm"></i>
                        <span>SMS Gateway</span>
                    </button>

                    <!-- Tab 9: Maintenance & Security -->
                    <button type="button" @click="setTab('maintenance')"
                        :class="activeTab === 'maintenance' 
                            ? 'bg-rose-500 text-white font-black shadow-md shadow-rose-500/20' 
                            : 'bg-gray-100 dark:bg-slate-900/60 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 font-bold'"
                        class="px-4 py-2 rounded-xl text-xs transition flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-sm"></i>
                        <span>Maintenance</span>
                    </button>
                </nav>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 1: BRANDING & LOGOS -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 'branding'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-6 sm:p-8 space-y-8">
                <!-- Section Header -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-lg font-bold">
                        <i class="fa-solid fa-palette"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white">Visual Assets & Brand Identity</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Configure your website logo, admin panel brand, and browser favicon icons.</p>
                    </div>
                </div>

                <!-- 3 Logo Cards Grid -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- A. Main Header Logo -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 rounded-2xl border border-gray-200 dark:border-slate-700/70 p-5 space-y-4 flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                                    <i class="fa-solid fa-image text-amber-400"></i>
                                    <span>Main Player Logo</span>
                                </label>
                                <span class="text-[9px] font-black px-2 py-0.5 bg-amber-400/10 text-amber-500 rounded-full border border-amber-400/20">
                                    PNG / SVG
                                </span>
                            </div>
                            
                            <!-- Visual Box Preview -->
                            <div class="h-28 bg-slate-950 rounded-xl flex items-center justify-center p-4 border border-slate-800 relative overflow-hidden shadow-inner group">
                                <template x-if="siteLogoPreview">
                                    <img :src="siteLogoPreview" alt="Main Logo" class="max-h-20 max-w-full object-contain filter drop-shadow">
                                </template>
                                <template x-if="!siteLogoPreview">
                                    <div class="text-amber-400 font-black text-xl tracking-wider">{{ strtoupper($settings['site_name'] ?? config('app.name', 'Lak44')) }}</div>
                                </template>
                            </div>
                            
                            <p class="text-[11px] text-gray-500 dark:text-slate-400">Recommended size: 260×68px. Displayed in top navigation bar.</p>
                        </div>

                        <div class="space-y-2 pt-2 border-t border-gray-200 dark:border-slate-800">
                            <label class="block text-[11px] font-bold text-gray-700 dark:text-slate-300">Upload New File:</label>
                            <input type="file" name="site_logo_file" accept="image/*" @change="previewFile($event, 'siteLogoPreview')"
                                class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-amber-400 file:text-slate-950 hover:file:bg-amber-500 cursor-pointer">
                            <details class="text-[11px] text-gray-400 pt-1">
                                <summary class="cursor-pointer font-bold hover:text-amber-400 transition">Or custom URL</summary>
                                <input type="text" name="site_logo" value="{{ $settings['site_logo'] ?? '' }}" placeholder="/uploads/logos/... or https://"
                                    class="mt-2 w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            </details>
                        </div>
                    </div>

                    <!-- B. Admin Panel Logo -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 rounded-2xl border border-gray-200 dark:border-slate-700/70 p-5 space-y-4 flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                                    <i class="fa-solid fa-user-shield text-indigo-400"></i>
                                    <span>Admin Panel Logo</span>
                                </label>
                                <span class="text-[9px] font-black px-2 py-0.5 bg-indigo-500/10 text-indigo-400 rounded-full border border-indigo-500/20">
                                    SIDEBAR
                                </span>
                            </div>
                            
                            <!-- Visual Box Preview -->
                            <div class="h-28 bg-slate-950 rounded-xl flex items-center justify-center p-4 border border-slate-800 relative overflow-hidden shadow-inner">
                                <template x-if="adminLogoPreview">
                                    <img :src="adminLogoPreview" alt="Admin Logo" class="max-h-20 max-w-full object-contain filter drop-shadow">
                                </template>
                                <template x-if="!adminLogoPreview">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-lg bg-amber-400 text-slate-950 font-black flex items-center justify-center text-sm">B</div>
                                        <span class="font-black text-amber-400 text-sm tracking-wider">CMS ADMIN</span>
                                    </div>
                                </template>
                            </div>

                            <p class="text-[11px] text-gray-500 dark:text-slate-400">Displayed in sidebar header and admin login screen.</p>
                        </div>

                        <div class="space-y-2 pt-2 border-t border-gray-200 dark:border-slate-800">
                            <label class="block text-[11px] font-bold text-gray-700 dark:text-slate-300">Upload New File:</label>
                            <input type="file" name="admin_logo_file" accept="image/*" @change="previewFile($event, 'adminLogoPreview')"
                                class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
                            <details class="text-[11px] text-gray-400 pt-1">
                                <summary class="cursor-pointer font-bold hover:text-indigo-400 transition">Or custom URL</summary>
                                <input type="text" name="admin_logo" value="{{ $settings['admin_logo'] ?? '' }}" placeholder="https://..."
                                    class="mt-2 w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                            </details>
                        </div>
                    </div>

                    <!-- C. Browser Favicon -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 rounded-2xl border border-gray-200 dark:border-slate-700/70 p-5 space-y-4 flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                                    <i class="fa-solid fa-globe text-emerald-400"></i>
                                    <span>Browser Favicon</span>
                                </label>
                                <span class="text-[9px] font-black px-2 py-0.5 bg-emerald-500/10 text-emerald-400 rounded-full border border-emerald-500/20">
                                    ICO / PNG
                                </span>
                            </div>
                            
                            <!-- Visual Box Preview -->
                            <div class="h-28 bg-slate-950 rounded-xl flex items-center justify-center p-4 border border-slate-800 relative overflow-hidden shadow-inner">
                                <template x-if="faviconPreview">
                                    <img :src="faviconPreview" alt="Favicon" class="w-12 h-12 object-contain filter drop-shadow">
                                </template>
                                <template x-if="!faviconPreview">
                                    <div class="w-12 h-12 rounded-full border-2 border-dashed border-emerald-400/50 flex items-center justify-center text-emerald-400 text-xs font-black">FAV</div>
                                </template>
                            </div>

                            <p class="text-[11px] text-gray-500 dark:text-slate-400">Displayed on browser tab icon and bookmark shortcuts.</p>
                        </div>

                        <div class="space-y-2 pt-2 border-t border-gray-200 dark:border-slate-800">
                            <label class="block text-[11px] font-bold text-gray-700 dark:text-slate-300">Upload New File:</label>
                            <input type="file" name="favicon_file" accept="image/*,.ico" @change="previewFile($event, 'faviconPreview')"
                                class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-emerald-500 file:text-slate-950 hover:file:bg-emerald-600 cursor-pointer">
                            <details class="text-[11px] text-gray-400 pt-1">
                                <summary class="cursor-pointer font-bold hover:text-emerald-400 transition">Or custom URL</summary>
                                <input type="text" name="favicon" value="{{ $settings['favicon'] ?? '' }}" placeholder="https://.../favicon.ico"
                                    class="mt-2 w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-2.5 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                            </details>
                        </div>
                    </div>
                </div>

                <hr class="border-gray-100 dark:border-slate-700/60">

                <!-- Platform Text Identifiers -->
                <div>
                    <h4 class="text-sm font-black text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-signature text-amber-500"></i>
                        <span>Platform Identifiers & Currency</span>
                    </h4>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Site / Platform Name</label>
                            <input type="text" name="site_name" x-model="siteName" value="{{ $settings['site_name'] ?? config('app.name', 'Lak44') }}" required
                                class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Currency Code</label>
                            <input type="text" name="currency_code" value="{{ $settings['currency_code'] ?? 'BDT' }}" required
                                class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold font-mono text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400 uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Logo Text (Fallback)</label>
                            <input type="text" name="logo_text" value="{{ $settings['logo_text'] ?? strtoupper(config('app.name', 'Lak44')) }}"
                                class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Brand Tagline / Slogan</label>
                            <input type="text" name="site_tagline" value="{{ $settings['site_tagline'] ?? 'Best Online Casino & Gaming Platform' }}"
                                class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        </div>
                    </div>

                    <!-- SEO & Search Engine Metadata -->
                    <h4 class="text-xs font-black uppercase tracking-wider text-gray-500 dark:text-slate-400 flex items-center gap-2 border-b border-gray-100 dark:border-slate-700/60 pb-2 mt-6">
                        <i class="fa-solid fa-magnifying-glass-chart text-emerald-500"></i>
                        <span>Search Engine Optimization (SEO) & Google Meta Tags</span>
                    </h4>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Site SEO Title (গুগল সার্চ ও ব্রাউজার ট্যাব টাইটেল)</label>
                            <input type="text" name="site_title" value="{{ $settings['site_title'] ?? (config('app.name', 'Lak44') . ' - সেরা অনলাইন গেমিং ও লাইভ ক্যাসিনো প্ল্যাটফর্ম | Official Site') }}"
                                class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Meta Description (গুগল সার্চ রেজাল্ট বিবরণ)</label>
                            <textarea name="site_description" rows="3"
                                class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-emerald-400">{{ $settings['site_description'] ?? '🔥 সবচেয়ে উত্তেজনাকর গেমিং অভিজ্ঞতা এখন এক ক্লিকেই! 🔥 আপনার প্রিয় গেমগুলো যেমন— Mega Wheel, Super Ace, Crazy Time, Coin Toss এবং আরও অনেক রোমাঞ্চকর গেম উপভোগ করতে আজই ভিজিট করুন' }}</textarea>
                            <span class="text-[11px] text-gray-400">গুগল সার্চ রেজাল্টে সাইটের লিংকের নিচে এই বিস্তারিত বিবরণটি প্রদর্শিত হবে।</span>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Meta Keywords (ট্যাগসমূহ - কমা দিয়ে আলাদা করুন)</label>
                            <input type="text" name="site_keywords" value="{{ $settings['site_keywords'] ?? 'Lak44, lak44.com, Mega Wheel, Super Ace, Crazy Time, Coin Toss, অনলাইন গেমিং, লাইভ ক্যাসিনো, স্লট গেম, বাংলাদেশ অনলাইন ক্যাসিনো, Best Online Casino Bangladesh' }}"
                                class="w-full bg-gray-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 2: THEME & COLOR TOKENS (LIVE REACTIVE PREVIEW) -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 'theme'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-6 sm:p-8 space-y-6">
                <!-- Section Header -->
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center text-lg font-bold">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-black text-gray-900 dark:text-white">Player Theme & Design Tokens</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">Customize global color variables and watch the live reactive preview update instantly.</p>
                        </div>
                    </div>

                    <!-- 1-Click Theme Preset Pills -->
                    <div class="flex items-center gap-2 flex-wrap bg-gray-50 dark:bg-slate-900 p-2 rounded-xl border border-gray-200 dark:border-slate-700">
                        <span class="text-[11px] font-black text-gray-500 dark:text-slate-400 px-2 flex items-center gap-1">
                            <i class="fa-solid fa-swatchbook text-amber-400"></i>
                            <span>Presets:</span>
                        </span>
                        <button type="button" @click="applyPreset('#ffd700', '#ff8008', '#070b18', '#0f172a', '#f8fafc', '#94a3b8', '#334155', '#00ffcc')"
                            class="px-2.5 py-1 text-[11px] font-black rounded-lg bg-amber-400/20 text-amber-500 border border-amber-400/40 hover:bg-amber-400 hover:text-slate-950 transition flex items-center gap-1.5 cursor-pointer">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#ffd700]"></span>
                            <span>Royal Gold</span>
                        </button>
                        <button type="button" @click="applyPreset('#00ffcc', '#38bdf8', '#050b14', '#0e1a2d', '#f0fdf4', '#7dd3fc', '#1e3a5f', '#fbbf24')"
                            class="px-2.5 py-1 text-[11px] font-black rounded-lg bg-cyan-400/20 text-cyan-400 border border-cyan-400/40 hover:bg-cyan-400 hover:text-slate-950 transition flex items-center gap-1.5 cursor-pointer">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#00ffcc]"></span>
                            <span>Cyber Neon</span>
                        </button>
                        <button type="button" @click="applyPreset('#10b981', '#059669', '#05140e', '#0d281e', '#ecfdf5', '#6ee7b7', '#134e3f', '#ffd700')"
                            class="px-2.5 py-1 text-[11px] font-black rounded-lg bg-emerald-400/20 text-emerald-400 border border-emerald-400/40 hover:bg-emerald-400 hover:text-slate-950 transition flex items-center gap-1.5 cursor-pointer">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#10b981]"></span>
                            <span>Emerald Dragon</span>
                        </button>
                        <button type="button" @click="applyPreset('#f43f5e', '#e11d48', '#140508', '#280e14', '#fff1f2', '#fda4af', '#4c111e', '#ffd700')"
                            class="px-2.5 py-1 text-[11px] font-black rounded-lg bg-rose-400/20 text-rose-400 border border-rose-400/40 hover:bg-rose-400 hover:text-white transition flex items-center gap-1.5 cursor-pointer">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#f43f5e]"></span>
                            <span>Ruby Crimson</span>
                        </button>
                    </div>
                </div>

                <!-- Theme Grid: Inputs (Left 7 cols) & Live Mockup (Right 5 cols) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 pt-2">
                    <!-- Left: Form Inputs -->
                    <div class="lg:col-span-7 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <!-- 1. Primary -->
                            <div class="bg-gray-50 dark:bg-slate-900 p-3.5 rounded-xl border border-gray-200 dark:border-slate-700/80">
                                <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-1.5">Primary / Brand Accent</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="primary" class="w-10 h-10 rounded-xl border-0 cursor-pointer bg-transparent p-0">
                                    <input type="text" name="theme_primary_color" x-model="primary" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-2.5 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>

                            <!-- 2. Secondary -->
                            <div class="bg-gray-50 dark:bg-slate-900 p-3.5 rounded-xl border border-gray-200 dark:border-slate-700/80">
                                <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-1.5">Secondary Gradient</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="secondary" class="w-10 h-10 rounded-xl border-0 cursor-pointer bg-transparent p-0">
                                    <input type="text" name="theme_secondary_color" x-model="secondary" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-2.5 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>

                            <!-- 3. Background -->
                            <div class="bg-gray-50 dark:bg-slate-900 p-3.5 rounded-xl border border-gray-200 dark:border-slate-700/80">
                                <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-1.5">Player Page Background</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="bg" class="w-10 h-10 rounded-xl border-0 cursor-pointer bg-transparent p-0">
                                    <input type="text" name="theme_bg_color" x-model="bg" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-2.5 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>

                            <!-- 4. Surface Card -->
                            <div class="bg-gray-50 dark:bg-slate-900 p-3.5 rounded-xl border border-gray-200 dark:border-slate-700/80">
                                <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-1.5">Surface / Card Container</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="surface" class="w-10 h-10 rounded-xl border-0 cursor-pointer bg-transparent p-0">
                                    <input type="text" name="theme_surface_color" x-model="surface" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-2.5 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>

                            <!-- 5. Main Text -->
                            <div class="bg-gray-50 dark:bg-slate-900 p-3.5 rounded-xl border border-gray-200 dark:border-slate-700/80">
                                <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-1.5">Main Body & Headings Text</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="text" class="w-10 h-10 rounded-xl border-0 cursor-pointer bg-transparent p-0">
                                    <input type="text" name="theme_text_color" x-model="text" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-2.5 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>

                            <!-- 6. Muted Text -->
                            <div class="bg-gray-50 dark:bg-slate-900 p-3.5 rounded-xl border border-gray-200 dark:border-slate-700/80">
                                <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-1.5">Muted Subtitles & Labels</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="muted" class="w-10 h-10 rounded-xl border-0 cursor-pointer bg-transparent p-0">
                                    <input type="text" name="theme_muted_color" x-model="muted" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-2.5 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>

                            <!-- 7. Border Color -->
                            <div class="bg-gray-50 dark:bg-slate-900 p-3.5 rounded-xl border border-gray-200 dark:border-slate-700/80">
                                <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-1.5">Card Borders & Dividers</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="border" class="w-10 h-10 rounded-xl border-0 cursor-pointer bg-transparent p-0">
                                    <input type="text" name="theme_border_color" x-model="border" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-2.5 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>

                            <!-- 8. Active Accent Glow -->
                            <div class="bg-gray-50 dark:bg-slate-900 p-3.5 rounded-xl border border-gray-200 dark:border-slate-700/80">
                                <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-1.5">Success & Balance Glow</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" x-model="accent" class="w-10 h-10 rounded-xl border-0 cursor-pointer bg-transparent p-0">
                                    <input type="text" name="theme_accent_color" x-model="accent" class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-2.5 uppercase focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                </div>
                            </div>
                        </div>

                        <!-- Default Appearance Mode -->
                        <div class="bg-gray-50 dark:bg-slate-900 p-4 rounded-xl border border-gray-200 dark:border-slate-700/80">
                            <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-1.5">Initial Default Mode</label>
                            <select name="theme_default_mode" x-model="defaultMode"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                <option value="default">Default Custom Brand Theme</option>
                                <option value="dark">Dark Mode (Obsidian Deep Dark)</option>
                                <option value="light">Light Mode (Clean Slate White)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Right: Live Reactive Mockup Preview (5 cols) -->
                    <div class="lg:col-span-5">
                        <div class="sticky top-6 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black text-gray-500 uppercase tracking-wider flex items-center gap-2">
                                    <i class="fa-solid fa-mobile-screen-button text-amber-500"></i>
                                    <span>Interactive Player Preview</span>
                                </span>
                                <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-500 font-mono font-black border border-emerald-500/20">
                                    LIVE REVENUE PREVIEW
                                </span>
                            </div>

                            <!-- Live Mockup Box -->
                            <div :style="`background: ${bg}; color: ${text}; border: 1.5px solid ${border};`"
                                class="rounded-2xl p-4 shadow-2xl overflow-hidden space-y-3.5 transition-colors duration-200">
                                
                                <!-- Mockup Top Header Navbar -->
                                <div style="background: #ffd700;" class="rounded-xl px-3 py-2 flex items-center justify-between text-slate-950 shadow">
                                    <div class="flex items-center gap-2 font-black text-xs">
                                        <i class="fa-solid fa-bars text-sm"></i>
                                        <span class="font-extrabold tracking-wider" x-text="siteName || '{{ strtoupper(config('app.name', 'Lak44')) }}'"></span>
                                    </div>
                                    <div :style="`border-color: ${primary};`" class="bg-slate-950 text-white px-2.5 py-1 rounded-full border flex items-center gap-1.5 text-[11px] font-mono shadow-sm">
                                        <span :style="`color: ${accent};`" class="font-black">৳ 5,420.00</span>
                                        <span :style="`background: linear-gradient(135deg, ${secondary}, ${primary});`" class="w-4 h-4 rounded-full text-slate-950 font-black flex items-center justify-center text-[10px]">+</span>
                                    </div>
                                </div>

                                <!-- Mockup Category Tabs -->
                                <div class="flex items-center gap-1.5 overflow-hidden">
                                    <div :style="`background: linear-gradient(135deg, ${secondary}, ${primary}); color: #000;`" class="px-3 py-1 rounded-lg text-[10px] font-black shadow flex items-center gap-1">
                                        <i class="fa-solid fa-fire"></i>
                                        <span>Hot Games</span>
                                    </div>
                                    <div :style="`background: ${surface}; border: 1px solid ${border}; color: ${muted};`" class="px-2.5 py-1 rounded-lg text-[10px] font-bold flex items-center gap-1">
                                        <i class="fa-solid fa-dice"></i>
                                        <span>Casino</span>
                                    </div>
                                    <div :style="`background: ${surface}; border: 1px solid ${border}; color: ${muted};`" class="px-2.5 py-1 rounded-lg text-[10px] font-bold flex items-center gap-1">
                                        <i class="fa-solid fa-gem"></i>
                                        <span>Slots</span>
                                    </div>
                                </div>

                                <!-- Mockup Game Card & Balance Summary -->
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div :style="`background: ${surface}; border: 1px solid ${border};`" class="rounded-xl p-2.5 relative overflow-hidden">
                                        <div :style="`background: linear-gradient(135deg, ${surface}, #1e293b);`" class="h-16 rounded-lg mb-2 flex items-center justify-center">
                                            <i :style="`color: ${primary};`" class="fa-solid fa-gamepad text-2xl"></i>
                                        </div>
                                        <div class="text-[11px] font-black truncate">Gates of Olympus</div>
                                        <div :style="`color: ${muted};`" class="text-[9px] mb-2 font-semibold">Pragmatic Play</div>
                                        <button type="button" :style="`background: linear-gradient(135deg, ${secondary}, ${primary});`" class="w-full py-1 text-[10px] font-black text-slate-950 rounded-lg shadow">
                                            PLAY NOW
                                        </button>
                                    </div>

                                    <div :style="`background: ${surface}; border: 1px solid ${border};`" class="rounded-xl p-2.5 flex flex-col justify-between">
                                        <div>
                                            <div :style="`color: ${muted};`" class="text-[9px] uppercase font-bold tracking-wider">Main Balance</div>
                                            <div :style="`color: ${accent};`" class="text-sm font-black font-mono mt-0.5">৳ 5,420.00</div>
                                            <div :style="`color: ${muted};`" class="text-[9px] uppercase font-bold tracking-wider mt-2">Bonus Cash</div>
                                            <div :style="`color: ${primary};`" class="text-xs font-black font-mono mt-0.5">৳ 250.00</div>
                                        </div>
                                        <div :style="`border-top: 1px solid ${border};`" class="pt-2 flex items-center justify-between text-[10px]">
                                            <span :style="`color: ${muted};`">VIP Rank</span>
                                            <span :style="`color: ${primary};`" class="font-bold">Platinum</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 3: APPS & CUSTOMER SUPPORT -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 'apps'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-6 sm:p-8 space-y-6">
                <!-- Section Header -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center text-lg font-bold">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white">Customer Support & Mobile Applications</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Configure real-time live support channels, WhatsApp numbers, and mobile application download URLs.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Live Support URL -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="fa-brands fa-telegram text-sky-400 text-sm"></i>
                            <span>Live Support URL (Telegram / WhatsApp / LiveChat)</span>
                        </label>
                        <input type="url" name="live_support_url" value="{{ $settings['live_support_url'] ?? 'https://t.me/lak44_support' }}" required
                            class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">The target link triggered when players click Floating Support or Live Chat buttons.</span>
                    </div>

                    <!-- WhatsApp Number -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="fa-brands fa-whatsapp text-emerald-400 text-sm"></i>
                            <span>Official WhatsApp Number / Direct Chat Link</span>
                        </label>
                        <input type="text" name="whatsapp_number" value="{{ $settings['whatsapp_number'] ?? '+8801700000000' }}"
                            class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-bold font-mono text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">WhatsApp contact number or direct wa.me link for VIP support assistance.</span>
                    </div>

                    <!-- Player Mobile App Link -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                                <i class="fa-brands fa-android text-emerald-400 text-sm"></i>
                                <span>Player Mobile App Download Link (.APK)</span>
                            </label>
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">PLAYER APP</span>
                        </div>
                        <input type="url" name="app_download_url" value="{{ $settings['app_download_url'] ?? '#' }}" required placeholder="https://lak44.com/download/app.apk"
                            class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-bold font-mono text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">খেলোয়াড়দের (Players) জন্য প্রধান মোবাইল অ্যাপ্লিকেশন ডাউনলোড লিংক।</span>
                    </div>

                    <!-- Referral Partner App Link -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                                <i class="fa-solid fa-share-nodes text-purple-400 text-sm"></i>
                                <span>Referral Partner App Download Link (.APK)</span>
                            </label>
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-purple-500/10 text-purple-400 border border-purple-500/20">REFERRAL APP</span>
                        </div>
                        <input type="url" name="referral_app_download_url" value="{{ $settings['referral_app_download_url'] ?? '' }}" placeholder="https://lak44.com/download/referral-app.apk"
                            class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-bold font-mono text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">রেফারেল পার্টনারদের জন্য স্বতন্ত্র কাস্টম অ্যাপ ডাউনলোড লিংক।</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 4: AGENT & COMMISSIONS -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 'commissions'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-6 sm:p-8 space-y-6">
                <!-- Section Header -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-lg font-bold">
                        <i class="fa-solid fa-handshake"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white">Agent System & Global Commission Controls</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Set default commission rates for agent withdrawals, top-ups, limits, and player referral shares.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <!-- 1. Global Withdrawal Commission -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white">
                            Agent Withdrawal Commission (%)
                        </label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0" max="100" name="agent_withdraw_commission_rate" value="{{ $settings['agent_withdraw_commission_rate'] ?? '2.00' }}"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">%</span>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">Agent commission earned when approving player withdrawal requests.</span>
                    </div>

                    <!-- 2. Global Top-Up Commission -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white">
                            Agent Top-Up Commission (%)
                        </label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0" max="100" name="agent_topup_commission_rate" value="{{ $settings['agent_topup_commission_rate'] ?? '5.00' }}"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">%</span>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">Agent commission earned when topping up player balances.</span>
                    </div>

                    <!-- 3. Referral Deposit Commission -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white">
                            Player Referral Deposit Commission (%)
                        </label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0" max="100" name="referral_commission_rate" value="{{ $settings['referral_commission_rate'] ?? '2.00' }}"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">%</span>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">Percentage credited to Referrer's Main Balance on referred player deposits.</span>
                    </div>

                    <!-- 4. Min Player Top-Up -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white">
                            Player Top-Up Minimum Limit (BDT)
                        </label>
                        <div class="relative">
                            <input type="number" step="1" min="1" name="player_topup_min_amount" value="{{ $settings['player_topup_min_amount'] ?? '50' }}"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">৳</span>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">Minimum allowed top-up amount per transaction.</span>
                    </div>

                    <!-- 5. Max Player Top-Up -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white">
                            Player Top-Up Maximum Limit (BDT)
                        </label>
                        <div class="relative">
                            <input type="number" step="1" min="1" name="player_topup_max_amount" value="{{ $settings['player_topup_max_amount'] ?? '50000' }}"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">৳</span>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">Maximum allowed top-up amount per transaction.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 5: DEPOSIT & WAGERING -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 'deposit'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-6 sm:p-8 space-y-6">
                <!-- Section Header -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-lg font-bold">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white">Deposit Bonus & Wagering Turnover System</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Configure per-deposit bonus percentages, wagering multipliers, countdown timers, and deposit categories.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <!-- Deposit Bonus % -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white">
                            Per-Deposit Bonus Percentage (%)
                        </label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0" max="100" name="deposit_bonus_percentage" value="{{ $settings['deposit_bonus_percentage'] ?? '3.00' }}"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">%</span>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">Bonus percentage added to player balance upon deposit approval (e.g. 3% on ৳700 = ৳21 bonus).</span>
                    </div>

                    <!-- Turnover Multiplier -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white">
                            Deposit Turnover Multiplier (x)
                        </label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0" max="100" name="deposit_turnover_multiplier" value="{{ $settings['deposit_turnover_multiplier'] ?? '1.00' }}"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">x</span>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">Required wagering turnover before withdrawal is permitted (e.g. 1.0x on ৳500 = ৳500 turnover).</span>
                    </div>

                    <!-- Session Countdown Timer -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                        <label class="block text-xs font-black text-gray-900 dark:text-white">
                            Deposit Step 2 Timer (Minutes)
                        </label>
                        <div class="relative">
                            <input type="number" step="1" min="1" max="120" name="deposit_timer_minutes" value="{{ $settings['deposit_timer_minutes'] ?? '5' }}"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-12 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                            <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">min</span>
                        </div>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 block">Countdown duration shown on deposit step 2 payment window.</span>
                    </div>
                </div>

                <!-- Deposit Categories Tabs Setting -->
                <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-2">
                    <label class="block text-xs font-black text-gray-900 dark:text-white">
                        Deposit Account Categories / Tabs (Comma-Separated)
                    </label>
                    <input type="text" name="deposit_categories" value="{{ $settings['deposit_categories'] ?? 'Agent, Personal, Payment' }}"
                        placeholder="Agent, Personal, Payment"
                        class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                    <span class="text-[11px] text-gray-500 dark:text-slate-400 block">Categories displayed as top filter tabs on the player Deposit page (e.g. <code>Agent, Personal, Payment</code>).</span>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 6: BONUSES & REWARDS -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 'bonuses'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-6 sm:p-8 space-y-6">
                <!-- Section Header -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center text-lg font-bold">
                        <i class="fa-solid fa-gift"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white">Player Rewards & Automated Loyalty Programs</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Configure welcome signup bonuses, turnover multipliers, daily check-in rewards, and VIP points.</p>
                    </div>
                </div>

                <div class="space-y-6">
                    <!-- A. Welcome Registration Bonus Card -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-4">
                        <div class="flex items-center justify-between flex-wrap gap-3 pb-3 border-b border-gray-200 dark:border-slate-800">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-lg bg-amber-400/10 text-amber-500 flex items-center justify-center text-sm font-black">
                                    <i class="fa-solid fa-user-plus"></i>
                                </span>
                                <div>
                                    <h4 class="text-xs font-black text-gray-900 dark:text-white">New Signup Welcome Bonus</h4>
                                    <p class="text-[11px] text-gray-500 dark:text-slate-400">Automatically credited to new player's Bonus Balance upon successful account registration.</p>
                                </div>
                            </div>
                            
                            <!-- Custom iOS-style Switch -->
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="register_bonus_enabled" value="1" {{ ($settings['register_bonus_enabled'] ?? '1') === '1' ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-amber-400"></div>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">
                                    Bonus Amount (৳ / Currency)
                                </label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" max="10000" name="register_bonus_amount" value="{{ $settings['register_bonus_amount'] ?? '50.00' }}"
                                        class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                    <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">৳</span>
                                </div>
                                <span class="text-[11px] text-gray-500 dark:text-slate-400 block mt-1">Instant bonus credited on signup (e.g. ৳50.00).</span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">
                                    Wagering Multiplier Requirement (x)
                                </label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" max="100" name="register_bonus_turnover_multiplier" value="{{ $settings['register_bonus_turnover_multiplier'] ?? '1.00' }}"
                                        class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                    <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">x</span>
                                </div>
                                <span class="text-[11px] text-gray-500 dark:text-slate-400 block mt-1">Required wagering turnover on bonus before withdrawal (e.g. 1.00x).</span>
                            </div>
                        </div>
                    </div>

                    <!-- B. Daily Attendance / Check-in Rewards Card -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-4">
                        <div class="flex items-center justify-between flex-wrap gap-3 pb-3 border-b border-gray-200 dark:border-slate-800">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm font-black">
                                    <i class="fa-solid fa-calendar-check"></i>
                                </span>
                                <div>
                                    <h4 class="text-xs font-black text-gray-900 dark:text-white">Daily Login & Attendance Bonus</h4>
                                    <p class="text-[11px] text-gray-500 dark:text-slate-400">Claimable once every 24 hours by active players from their Profile Loyalty Rewards panel.</p>
                                </div>
                            </div>
                            
                            <!-- Custom iOS-style Switch -->
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="daily_bonus_enabled" value="1" {{ ($settings['daily_bonus_enabled'] ?? '1') === '1' ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">
                                    Daily Bonus Cash Amount (৳ / Currency)
                                </label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" max="5000" name="daily_bonus_amount" value="{{ $settings['daily_bonus_amount'] ?? '25.00' }}"
                                        class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-8 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                    <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">৳</span>
                                </div>
                                <span class="text-[11px] text-gray-500 dark:text-slate-400 block mt-1">Cash credited per daily attendance check-in.</span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">
                                    Daily VIP Loyalty Points
                                </label>
                                <div class="relative">
                                    <input type="number" step="1" min="0" max="10000" name="daily_bonus_points" value="{{ $settings['daily_bonus_points'] ?? '50' }}"
                                        class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-black text-gray-900 dark:text-white rounded-xl p-3 pr-12 focus:ring-2 focus:ring-amber-400 focus:outline-none">
                                    <span class="absolute right-3.5 top-3.5 text-xs font-black text-gray-400">pts</span>
                                </div>
                                <span class="text-[11px] text-gray-500 dark:text-slate-400 block mt-1">VIP points accumulated to upgrade player loyalty tier.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 7: NOTIFICATIONS & ALERTS -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 'alerts'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-6 sm:p-8 space-y-6">
                <!-- Section Header -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-400/10 text-amber-500 flex items-center justify-center text-lg font-bold">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white">Admin Push Notifications & Real-Time Telegram Alerts</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Control browser push notifications for admins and instant Telegram broadcast alerts on transactions.</p>
                    </div>
                </div>

                <!-- 1. Admin Push Notifications (FCM) Master Control -->
                <div class="bg-gray-50 dark:bg-slate-900/60 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-3">
                    <div class="flex items-center justify-between flex-wrap gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center text-base font-black shadow-md">
                                <i class="fa-solid fa-bell-ring"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="text-xs font-black text-gray-900 dark:text-white">অ্যাডমিন পুশ নোটিফিকেশন কন্ট্রোল (Admin Push Notifications)</h4>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black {{ ($settings['admin_push_notifications_enabled'] ?? '1') === '1' ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20' }}">
                                        <i class="fa-solid fa-circle mr-1 text-[7px] {{ ($settings['admin_push_notifications_enabled'] ?? '1') === '1' ? 'text-emerald-500 animate-pulse' : 'text-rose-500' }}"></i>
                                        {{ ($settings['admin_push_notifications_enabled'] ?? '1') === '1' ? 'ACTIVE' : 'PAUSED' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5">
                                    নতুন ডিপোজিট ও উইথড্র রিকোয়েস্ট এলে সাথে সাথে অ্যাডমিনের ডিভাইসে পুশ নোটিফিকেশন পাঠাবে। এটি বন্ধ রাখলেও ইউজার ও এজেন্ট নোটিফিকেশন স্বাভাবিক থাকবে।
                                </p>
                            </div>
                        </div>

                        <!-- iOS Switch -->
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="admin_push_notifications_enabled" value="1" {{ ($settings['admin_push_notifications_enabled'] ?? '1') === '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-amber-400"></div>
                        </label>
                    </div>
                </div>

                <!-- 2. Telegram Real-Time Alerts Box -->
                <div x-data="{ telegramEnabled: {{ ($settings['telegram_notifications_enabled'] ?? '0') === '1' ? 'true' : 'false' }} }" class="bg-gray-50 dark:bg-slate-900/60 p-5 sm:p-6 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-5">
                    <input type="hidden" name="telegram_settings_configured" value="1">
                    <div class="flex items-center justify-between flex-wrap gap-4 pb-4 border-b border-gray-200 dark:border-slate-800">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-sky-500 text-white flex items-center justify-center text-lg font-black shadow-md">
                                <i class="fa-brands fa-telegram"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="text-xs font-black text-gray-900 dark:text-white">Telegram Real-Time Transaction Alerts</h4>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black"
                                          :class="telegramEnabled ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-gray-200 dark:bg-slate-800 text-gray-400'">
                                        <i class="fa-solid fa-circle mr-1 text-[7px]" :class="telegramEnabled ? 'text-emerald-500 animate-pulse' : 'text-gray-400'"></i>
                                        <span x-text="telegramEnabled ? 'ONLINE' : 'MUTED'">{{ ($settings['telegram_notifications_enabled'] ?? '0') === '1' ? 'ONLINE' : 'MUTED' }}</span>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5">
                                    Send real-time alerts directly to your Telegram bot, group, or private channel for instant reaction.
                                </p>
                            </div>
                        </div>

                        <!-- iOS Switch -->
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="telegram_notifications_enabled" value="1" x-model="telegramEnabled" {{ ($settings['telegram_notifications_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-sky-500"></div>
                        </label>
                    </div>

                    <!-- Trigger Filters -->
                    <div>
                        <label class="block text-xs font-black text-gray-700 dark:text-slate-300 mb-2">Notification Triggers:</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-center gap-3 p-3.5 rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 cursor-pointer hover:border-sky-400 transition">
                                <input type="checkbox" name="telegram_notify_deposits" value="1" {{ ($settings['telegram_notify_deposits'] ?? '1') === '1' ? 'checked' : '' }} class="w-4 h-4 rounded text-emerald-500 focus:ring-emerald-400">
                                <div>
                                    <span class="text-xs font-bold text-gray-800 dark:text-slate-200 flex items-center gap-1.5">
                                        <i class="fa-solid fa-circle-down text-emerald-500"></i> New Deposit Requests
                                    </span>
                                    <span class="text-[10px] text-gray-400 block">Trigger alert when player submits deposit with TrxID</span>
                                </div>
                            </label>
                            <label class="flex items-center gap-3 p-3.5 rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 cursor-pointer hover:border-sky-400 transition">
                                <input type="checkbox" name="telegram_notify_withdrawals" value="1" {{ ($settings['telegram_notify_withdrawals'] ?? '1') === '1' ? 'checked' : '' }} class="w-4 h-4 rounded text-rose-500 focus:ring-rose-400">
                                <div>
                                    <span class="text-xs font-bold text-gray-800 dark:text-slate-200 flex items-center gap-1.5">
                                        <i class="fa-solid fa-circle-up text-rose-500"></i> New Withdrawal Requests
                                    </span>
                                    <span class="text-[10px] text-gray-400 block">Trigger alert when player requests cashout / payout</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Bot Token & Chat ID -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-gray-700 dark:text-slate-300">Telegram Bot Token</label>
                                <a href="https://t.me/BotFather" target="_blank" class="text-[11px] text-sky-500 hover:underline font-bold flex items-center gap-1">
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i> @BotFather
                                </a>
                            </div>
                            <div class="relative">
                                <input type="password" id="telegram_bot_token" name="telegram_bot_token" placeholder="Enter bot token (e.g. 123456789:ABCdef...)"
                                    class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 pr-10 focus:ring-2 focus:ring-sky-400 focus:outline-none">
                                <button type="button" onclick="togglePasswordVisibility('telegram_bot_token', this)" class="absolute right-3.5 top-3.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xs cursor-pointer">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                            @php
                                $maskedBotToken = \App\Services\TelegramService::getMaskedBotToken();
                            @endphp
                            @if(!empty($maskedBotToken))
                                <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                    <i class="fa-solid fa-shield-halved text-[10px]"></i>
                                    <span>Current: <code class="font-mono bg-emerald-50 dark:bg-emerald-950/60 px-1 py-0.5 rounded text-[10.5px]">{{ $maskedBotToken }}</code></span>
                                </div>
                            @else
                                <span class="text-[10px] text-amber-500 block mt-1">No Bot Token set. Messages cannot be delivered without a bot token.</span>
                            @endif
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-gray-700 dark:text-slate-300">Telegram Chat / Group ID</label>
                                <a href="https://t.me/userinfobot" target="_blank" class="text-[11px] text-sky-500 hover:underline font-bold flex items-center gap-1">
                                    <i class="fa-solid fa-id-badge text-[9px]"></i> Find ID (@userinfobot)
                                </a>
                            </div>
                            <input type="text" id="telegram_chat_id" name="telegram_chat_id" value="{{ $settings['telegram_chat_id'] ?? '' }}" placeholder="e.g. 123456789 or -1001234567890"
                                class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-sky-400 focus:outline-none">
                            <span class="text-[10px] text-gray-400 block mt-1">For channels or groups, add your bot as Admin with message send permission.</span>
                        </div>
                    </div>

                    <!-- Test Button -->
                    <div class="pt-3 border-t border-gray-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-[11px] text-gray-500 dark:text-slate-400 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-info text-sky-400"></i>
                            <span>You can test your Telegram connection anytime to verify bot credentials.</span>
                        </div>
                        <button type="button" id="btnTestTelegram" onclick="runTelegramConnectionTest()"
                            class="px-5 py-2.5 bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs rounded-xl shadow-md shadow-sky-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-brands fa-telegram text-base" id="btnTestTelegramIcon"></i>
                            <span id="btnTestTelegramText">Send Test Alert</span>
                        </button>
                    </div>
                </div>

                <!-- 3. Dedicated Push Notification Page Quick Access -->
                <div class="p-5 bg-gradient-to-r from-amber-500/10 via-slate-850 to-blue-500/10 border border-amber-500/30 rounded-2xl flex items-center justify-between flex-wrap gap-4 shadow-sm">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center text-lg font-black shadow">
                            <i class="fa-solid fa-bullhorn"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                <span>Push Notice & In-App Popups Center</span>
                                <span class="px-2 py-0.5 text-[10px] bg-amber-400 text-slate-950 font-black rounded-full">DEDICATED HUB</span>
                            </h4>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">
                                মোবাইল পুশ নোটিফিকেশন বার এবং ইন-অ্যাপ এন্ট্রি পপআপ সরাসরি আলাদা ডেডিকেটেড পেজে ম্যানেজ করুন।
                            </p>
                        </div>
                    </div>

                    <a href="{{ route('admin.notifications.index') }}" class="px-5 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-black text-xs rounded-xl shadow transition flex items-center gap-2">
                        <span>Open Notifications Center &rarr;</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 8: SMS GATEWAYS (DEVBD, BULKSMSBD ISMS, BULKSMSBD NET) -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 'sms'" x-cloak class="space-y-6"
             x-data="{
                 smsEnabled: {{ ($settings['sms_enabled'] ?? '1') !== '0' ? 'true' : 'false' }},
                 failoverEnabled: {{ \App\Services\SmsService::isFailoverEnabled() ? 'true' : 'false' }},
                 g1: {{ \App\Services\SmsService::isGateway1Enabled() ? 'true' : 'false' }},
                 g2: {{ \App\Services\SmsService::isGateway2Enabled() ? 'true' : 'false' }},
                 g3: {{ \App\Services\SmsService::isGateway3Enabled() ? 'true' : 'false' }},
                 selectGateway(which) {
                     if (!this.failoverEnabled) {
                         if (which === 1 && this.g1) { this.g2 = false; this.g3 = false; }
                         if (which === 2 && this.g2) { this.g1 = false; this.g3 = false; }
                         if (which === 3 && this.g3) { this.g1 = false; this.g2 = false; }
                     }
                 },
                 onFailoverToggle() {
                     if (!this.failoverEnabled) {
                         // Enforce single active gateway when failover is disabled
                         if (this.g1) { this.g2 = false; this.g3 = false; }
                         else if (this.g2) { this.g3 = false; }
                     }
                 }
             }">
            <input type="hidden" name="sms_gateways_configured" value="1">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-6 sm:p-8 space-y-6">
                <!-- Section Header -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-lg font-bold">
                        <i class="fa-solid fa-comment-sms"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white">SMS API Gateways Configuration (DevBD, BulkSMSBD ISMS &amp; BulkSMSBD Net)</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Select a single dedicated SMS gateway or optionally enable cascading failover across active gateways.</p>
                    </div>
                </div>

                <div class="space-y-6">
                    <!-- SMS System Master Toggle -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 flex items-center justify-between flex-wrap gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <h4 class="text-xs font-black text-gray-900 dark:text-white">Enable Real-Time SMS System (Master Switch)</h4>
                                <span class="px-2 py-0.5 text-[9px] font-black rounded-full"
                                      :class="smsEnabled ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-gray-200 dark:bg-slate-700 text-gray-500'"
                                      x-text="smsEnabled ? 'ACTIVE' : 'DISABLED'">
                                    {{ ($settings['sms_enabled'] ?? '1') !== '0' ? 'ACTIVE' : 'DISABLED' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-500 dark:text-slate-400">When enabled, phone verification, PIN reset, and security actions will dispatch real SMS OTPs.</p>
                        </div>

                        <!-- iOS Switch -->
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="sms_enabled" value="1" x-model="smsEnabled" {{ ($settings['sms_enabled'] ?? '1') !== '0' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                        </label>
                    </div>

                    <!-- Routing Policy Control (Single Gateway vs Multi-Gateway Failover) -->
                    <div class="p-4 bg-gradient-to-r from-amber-500/10 via-slate-900/40 to-blue-500/10 border border-amber-500/30 rounded-2xl text-[11px] text-slate-300 space-y-3">
                        <div class="flex items-center justify-between flex-wrap gap-3">
                            <div class="flex items-center gap-2 font-bold text-amber-400 text-xs">
                                <i class="fa-solid fa-route"></i>
                                <span>স্মার্ট এসএমএস রাউটিং মোড (Gateway Routing Mode)</span>
                                <span class="px-2 py-0.5 text-[9px] font-black rounded-full"
                                      :class="failoverEnabled ? 'bg-amber-500/20 text-amber-300' : 'bg-sky-500/20 text-sky-300'"
                                      x-text="failoverEnabled ? 'FAILOVER ENABLED' : 'STRICT SINGLE GATEWAY'"></span>
                            </div>
                            <label class="inline-flex items-center gap-2.5 cursor-pointer bg-slate-900/70 px-3 py-1.5 rounded-xl border border-slate-700">
                                <span class="text-[11px] font-bold text-slate-200">Multi-Gateway Failover</span>
                                <input type="checkbox" name="sms_failover_enabled" value="1" x-model="failoverEnabled" @change="onFailoverToggle()" class="sr-only peer">
                                <div class="relative w-9 h-5 bg-slate-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-400"></div>
                            </label>
                        </div>
                        <p class="text-[10.5px] text-slate-400">
                            <span x-show="!failoverEnabled"><b>Strict Single Gateway (Default):</b> যে Gateway ON করবেন, শুধুমাত্র সেটিই কাজ করবে এবং অন্যগুলো স্বয়ংক্রিয়ভাবে বন্ধ থাকবে।</span>
                            <span x-show="failoverEnabled" style="display:none;"><b>Cascading Failover:</b> একাধিক Gateway ON থাকলে ১ → ২ → ৩ ক্রমানুসারে ব্যাকআপ হিসেবে কাজ করবে।</span>
                        </p>
                    </div>

                    <!-- Gateway 1: DevBD -->
                    <div class="bg-gray-50 dark:bg-slate-900/40 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-4">
                        <div class="flex items-center justify-between flex-wrap gap-4 border-b border-gray-200 dark:border-slate-700/60 pb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-sky-500/10 text-sky-400 flex items-center justify-center font-bold text-sm">
                                    <span>G1</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                                        Gateway 1: DevBD SMS Gateway
                                        <span class="px-2 py-0.5 text-[9px] font-black rounded-full"
                                              :class="g1 ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-gray-200 dark:bg-slate-700 text-gray-500'"
                                              x-text="g1 ? 'ACTIVE' : 'DISABLED'">
                                            {{ \App\Services\SmsService::isGateway1Enabled() ? 'ACTIVE' : 'DISABLED' }}
                                        </span>
                                    </h4>
                                    <p class="text-[10.5px] text-gray-500 dark:text-slate-400">Primary SMS gateway</p>
                                </div>
                            </div>

                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="sms_gateway1_enabled" value="1" x-model="g1" @change="selectGateway(1)" {{ \App\Services\SmsService::isGateway1Enabled() ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Gateway 1 API Endpoint (HTTPS)</label>
                                <input type="url" name="sms_api_endpoint" value="{{ $settings['sms_api_endpoint'] ?? config('services.sms.endpoint', '') }}" placeholder="https://..."
                                    class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                                <span class="text-[10px] text-gray-400 block mt-1">Configured via Admin Settings or <code>SMS_ENDPOINT</code> in .env</span>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="text-xs font-bold text-gray-700 dark:text-slate-300">DevBD API Key</label>
                                    <span class="text-[10px] text-emerald-500 font-bold flex items-center gap-1">
                                        <i class="fa-solid fa-lock text-[9px]"></i> AES-256 Encrypted
                                    </span>
                                </div>
                                <div class="relative">
                                    <input type="password" id="sms_api_key" name="sms_api_key" placeholder="Enter new API key to update..."
                                        class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 pr-10 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                                    <button type="button" onclick="togglePasswordVisibility('sms_api_key', this)" class="absolute right-3.5 top-3.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xs cursor-pointer">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                                @php
                                    $maskedSmsKey = \App\Services\SmsService::getMaskedApiKey();
                                @endphp
                                @if(!empty($maskedSmsKey))
                                    <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-gray-500">
                                        <i class="fa-solid fa-circle-check text-emerald-500 text-[10px]"></i>
                                        <span>Current: <code class="font-mono bg-emerald-50 dark:bg-emerald-950/60 px-1 py-0.5 rounded text-[10.5px]">{{ $maskedSmsKey }}</code></span>
                                    </div>
                                @else
                                    <span class="text-[10px] text-amber-500 block mt-1">No API key set. DevBD will fail until configured.</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Gateway 2: BulkSMSBD -->
                    <div class="bg-gray-50 dark:bg-slate-900/40 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-4">
                        <div class="flex items-center justify-between flex-wrap gap-4 border-b border-gray-200 dark:border-slate-700/60 pb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-400 flex items-center justify-center font-bold text-sm">
                                    <span>G2</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                                        Gateway 2: BulkSMSBD Gateway
                                        <span class="px-2 py-0.5 text-[9px] font-black rounded-full"
                                              :class="g2 ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-gray-200 dark:bg-slate-700 text-gray-500'"
                                              x-text="g2 ? 'ACTIVE' : 'DISABLED'">
                                            {{ \App\Services\SmsService::isGateway2Enabled() ? 'ACTIVE' : 'DISABLED' }}
                                        </span>
                                        <span id="badge_balance_gateway2" class="hidden px-2 py-0.5 text-[10px] font-mono font-bold rounded-full bg-purple-500/10 text-purple-400 border border-purple-500/20"></span>
                                    </h4>
                                    <p class="text-[10.5px] text-gray-500 dark:text-slate-400">Fallback/secondary SMS gateway</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <button type="button" onclick="querySmsBalance('gateway2', this)"
                                    class="px-2.5 py-1.5 bg-purple-500/10 hover:bg-purple-500/20 text-purple-400 font-bold text-[11px] rounded-xl transition flex items-center gap-1.5 cursor-pointer border border-purple-500/20">
                                    <i class="fa-solid fa-wallet text-xs"></i>
                                    <span>Check Balance</span>
                                </button>

                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="sms_gateway2_enabled" value="1" x-model="g2" @change="selectGateway(2)" {{ \App\Services\SmsService::isGateway2Enabled() ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Gateway 2 API Endpoint (HTTPS)</label>
                                <input type="url" name="bulksmsbd_api_endpoint" value="{{ $settings['bulksmsbd_api_endpoint'] ?? config('services.sms.bulksmsbd_endpoint', '') }}" placeholder="https://..."
                                    class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-purple-400 focus:outline-none">
                                <span class="text-[10px] text-gray-400 block mt-1">Configured via Admin Settings or <code>BULKSMSBD_ENDPOINT</code> in .env</span>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="text-xs font-bold text-gray-700 dark:text-slate-300">BulkSMSBD API Key</label>
                                    <span class="text-[10px] text-purple-400 font-bold flex items-center gap-1">
                                        <i class="fa-solid fa-lock text-[9px]"></i> AES-256 Encrypted
                                    </span>
                                </div>
                                <div class="relative">
                                    <input type="password" id="bulksmsbd_api_key" name="bulksmsbd_api_key" placeholder="Enter BulkSMSBD API key..."
                                        class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 pr-10 focus:ring-2 focus:ring-purple-400 focus:outline-none">
                                    <button type="button" onclick="togglePasswordVisibility('bulksmsbd_api_key', this)" class="absolute right-3.5 top-3.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xs cursor-pointer">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                                @php
                                    $maskedBulkKey = \App\Services\SmsService::getMaskedBulksmsbdApiKey();
                                @endphp
                                @if(!empty($maskedBulkKey))
                                    <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-gray-500">
                                        <i class="fa-solid fa-circle-check text-purple-400 text-[10px]"></i>
                                        <span>Current: <code class="font-mono bg-purple-50 dark:bg-purple-950/60 px-1 py-0.5 rounded text-[10.5px]">{{ $maskedBulkKey }}</code></span>
                                    </div>
                                @else
                                    <span class="text-[10px] text-amber-500 block mt-1">No BulkSMSBD API key set. BulkSMSBD will fail until configured.</span>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Sender ID (Masking / Non-Masking)</label>
                                <input type="text" name="bulksmsbd_sender_id" value="{{ $settings['bulksmsbd_sender_id'] ?? '' }}" placeholder="Approved Sender ID (e.g. Brand Name or Number)"
                                    class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-purple-400 focus:outline-none">
                                <span class="text-[10px] text-gray-400 block mt-1">BulkSMSBD অনুমোদিত Sender ID</span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">SMS Type</label>
                                <select name="bulksmsbd_type" class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-purple-400 focus:outline-none">
                                    <option value="text" {{ ($settings['bulksmsbd_type'] ?? 'text') === 'text' ? 'selected' : '' }}>text (Plain Text / GSM)</option>
                                    <option value="unicode" {{ ($settings['bulksmsbd_type'] ?? '') === 'unicode' ? 'selected' : '' }}>unicode (Bangla / UTF-8)</option>
                                </select>
                                <span class="text-[10px] text-gray-400 block mt-1">Default: <code>text</code></span>
                            </div>
                        </div>
                    </div>

                    <!-- Gateway 3: BulkSMSBD Net -->
                    <div class="bg-gray-50 dark:bg-slate-900/40 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-4">
                        <div class="flex items-center justify-between flex-wrap gap-4 border-b border-gray-200 dark:border-slate-700/60 pb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-teal-500/10 text-teal-400 flex items-center justify-center font-bold text-sm">
                                    <span>G3</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                                        Gateway 3: BulkSMSBD Net Gateway
                                        <span class="px-2 py-0.5 text-[9px] font-black rounded-full"
                                              :class="g3 ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-gray-200 dark:bg-slate-700 text-gray-500'"
                                              x-text="g3 ? 'ACTIVE' : 'DISABLED'">
                                            {{ \App\Services\SmsService::isGateway3Enabled() ? 'ACTIVE' : 'DISABLED' }}
                                        </span>
                                        <span id="badge_balance_gateway3" class="hidden px-2 py-0.5 text-[10px] font-mono font-bold rounded-full bg-teal-500/10 text-teal-400 border border-teal-500/20"></span>
                                    </h4>
                                    <p class="text-[10.5px] text-gray-500 dark:text-slate-400">Tertiary SMS gateway</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <button type="button" onclick="querySmsBalance('gateway3', this)"
                                    class="px-2.5 py-1.5 bg-teal-500/10 hover:bg-teal-500/20 text-teal-400 font-bold text-[11px] rounded-xl transition flex items-center gap-1.5 cursor-pointer border border-teal-500/20">
                                    <i class="fa-solid fa-wallet text-xs"></i>
                                    <span>Check Balance</span>
                                </button>

                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="sms_gateway3_enabled" value="1" x-model="g3" @change="selectGateway(3)" {{ \App\Services\SmsService::isGateway3Enabled() ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Gateway 3 API Endpoint (HTTP/HTTPS)</label>
                                <input type="url" name="bulksmsbd_net_api_endpoint" value="{{ $settings['bulksmsbd_net_api_endpoint'] ?? config('services.sms.bulksmsbd_net_endpoint', '') }}" placeholder="https://..."
                                    class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-teal-400 focus:outline-none">
                                <span class="text-[10px] text-gray-400 block mt-1">Configured via Admin Settings or <code>BULKSMSBD_NET_ENDPOINT</code> in .env</span>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="text-xs font-bold text-gray-700 dark:text-slate-300">BulkSMSBD Net API Key</label>
                                    <span class="text-[10px] text-teal-400 font-bold flex items-center gap-1">
                                        <i class="fa-solid fa-lock text-[9px]"></i> AES-256 Encrypted
                                    </span>
                                </div>
                                <div class="relative">
                                    <input type="password" id="bulksmsbd_net_api_key" name="bulksmsbd_net_api_key" placeholder="Enter BulkSMSBD Net API key..."
                                        class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 pr-10 focus:ring-2 focus:ring-teal-400 focus:outline-none">
                                    <button type="button" onclick="togglePasswordVisibility('bulksmsbd_net_api_key', this)" class="absolute right-3.5 top-3.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xs cursor-pointer">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                                @php
                                    $maskedNetKey = \App\Services\SmsService::getMaskedBulksmsbdNetApiKey();
                                @endphp
                                @if(!empty($maskedNetKey))
                                    <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-gray-500">
                                        <i class="fa-solid fa-circle-check text-teal-400 text-[10px]"></i>
                                        <span>Current: <code class="font-mono bg-teal-50 dark:bg-teal-950/60 px-1 py-0.5 rounded text-[10.5px]">{{ $maskedNetKey }}</code></span>
                                    </div>
                                @else
                                    <span class="text-[10px] text-amber-500 block mt-1">No BulkSMSBD Net API key set.</span>
                                @endif
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">Sender ID (Masking / Non-Masking)</label>
                                <input type="text" name="bulksmsbd_net_sender_id" value="{{ $settings['bulksmsbd_net_sender_id'] ?? '880961' }}" placeholder="880961"
                                    class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-teal-400 focus:outline-none">
                                <span class="text-[10px] text-gray-400 block mt-1">Default: <code>880961</code></span>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">SMS Type</label>
                                <select name="bulksmsbd_net_type" class="w-full bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 text-xs font-mono font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-teal-400 focus:outline-none">
                                    <option value="text" {{ ($settings['bulksmsbd_net_type'] ?? 'text') === 'text' ? 'selected' : '' }}>text (Plain Text / GSM)</option>
                                    <option value="unicode" {{ ($settings['bulksmsbd_net_type'] ?? '') === 'unicode' ? 'selected' : '' }}>unicode (Bangla / UTF-8)</option>
                                </select>
                                <span class="text-[10px] text-gray-400 block mt-1">Default: <code>text</code></span>
                            </div>
                        </div>
                    </div>

                    <!-- Live Test SMS Box -->
                    <div class="p-5 bg-slate-900/60 border border-slate-700/80 rounded-2xl space-y-4">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center gap-2 font-bold text-slate-200 text-xs">
                                <i class="fa-solid fa-paper-plane text-emerald-400"></i>
                                <span>টেস্ট এসএমএস ভেরিফিকেশন (Live SMS Gateway Tester)</span>
                            </div>
                            <span class="text-[10.5px] text-slate-400">এখানে নম্বর লিখে সরাসরি টেস্ট এসএমএস পাঠিয়ে গেটওয়ে পরীক্ষা করুন</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <div class="sm:col-span-5">
                                <input type="text" id="sms_test_phone" placeholder="017XXXXXXXX"
                                    class="w-full bg-slate-800 border border-slate-700 text-xs font-mono font-bold text-white rounded-xl p-3 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                            </div>
                            <div class="sm:col-span-4">
                                <select id="sms_test_gateway" class="w-full bg-slate-800 border border-slate-700 text-xs font-bold text-white rounded-xl p-3 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                                    <option value="auto">Auto (Cascading Failover: 1 -> 2 -> 3)</option>
                                    <option value="gateway1">Force Gateway 1 (DevBD)</option>
                                    <option value="gateway2">Force Gateway 2 (BulkSMSBD ISMS)</option>
                                    <option value="gateway3">Force Gateway 3 (BulkSMSBD Net)</option>
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <button type="button" id="btnTestSms" onclick="runSmsConnectionTest()"
                                    class="w-full px-4 py-3 bg-emerald-500 hover:bg-emerald-600 text-slate-950 font-black text-xs rounded-xl shadow-md shadow-emerald-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
                                    <i class="fa-solid fa-paper-plane text-sm" id="btnTestSmsIcon"></i>
                                    <span id="btnTestSmsText">Send Test SMS</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Registration-Time SMS Verification -->
                    <div class="bg-gray-50 dark:bg-slate-900/60 p-5 rounded-2xl border border-gray-200 dark:border-slate-700/70 flex items-center justify-between flex-wrap gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <h4 class="text-xs font-black text-gray-900 dark:text-white">রেজিস্ট্রেশনকালীন SMS OTP ভেরিফিকেশন (Phone Verification at Registration)</h4>
                                <span class="px-2 py-0.5 text-[9px] font-black rounded-full {{ ($settings['registration_sms_verification_enabled'] ?? '0') === '1' ? 'bg-amber-400/10 text-amber-500 border border-amber-400/20' : 'bg-gray-200 dark:bg-slate-700 text-gray-500' }}">
                                    {{ ($settings['registration_sms_verification_enabled'] ?? '0') === '1' ? 'MANDATORY' : 'OPTIONAL (DEFAULT)' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-500 dark:text-slate-400">চালু থাকলে নতুন প্লেয়ারদের একাউন্ট রেজিস্ট্রেশনের সময় SMS OTP দিয়ে ফোন নম্বর ভেরিফাই করতে হবে। (ডিফল্ট: বন্ধ)</p>
                        </div>

                        <!-- iOS Switch -->
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="registration_sms_verification_enabled" value="1" {{ ($settings['registration_sms_verification_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500"></div>
                        </label>
                    </div>

                    <!-- Security Notice Box -->
                    <div class="p-4 bg-slate-900/40 border border-slate-700/50 rounded-2xl text-[11px] text-slate-400 space-y-1.5">
                        <div class="flex items-center gap-2 font-bold text-slate-300">
                            <i class="fa-solid fa-shield text-amber-400"></i>
                            <span>Security & Rate Limiting Enforcement</span>
                        </div>
                        <p>• Max 3 OTP sends per rolling 60-minute window per player/phone across PIN reset and Profile verification.</p>
                        <p>• 60-second cooldown between resends, and 5-minute cryptographic OTP expiration.</p>
                        <p>• Bangladeshi numbers are normalized and validated to <code>013-019</code> or <code>88013-88019</code>.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB 9: MAINTENANCE & SECURITY -->
        <!-- ======================================================== -->
        <div x-show="activeTab === 'maintenance'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm p-6 sm:p-8 space-y-6">
                <!-- Section Header -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-500 flex items-center justify-center text-lg font-bold">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white">Platform Maintenance & Emergency Lock</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Restrict access to public front-end during maintenance operations while keeping admin portal active.</p>
                    </div>
                </div>

                <!-- Maintenance Master Switch -->
                <div class="p-6 bg-rose-500/10 border border-rose-500/30 rounded-2xl space-y-3">
                    <div class="flex items-center justify-between flex-wrap gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <h4 class="text-sm font-black text-rose-500">Enable Maintenance Mode (Restricts Public Front-End)</h4>
                                <span class="px-2 py-0.5 text-[9px] font-black rounded-full {{ ($settings['maintenance_mode'] ?? '0') === '1' ? 'bg-rose-500 text-white' : 'bg-gray-200 dark:bg-slate-700 text-gray-500' }}">
                                    {{ ($settings['maintenance_mode'] ?? '0') === '1' ? 'LOCKED (MAINTENANCE ON)' : 'PUBLIC (NORMAL ACCESS)' }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-slate-300">
                                When enabled, players and visitors will see the maintenance notice screen. Admin panel will remain accessible.
                            </p>
                        </div>

                        <!-- iOS Switch -->
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="maintenance_mode" value="1" {{ ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-rose-500"></div>
                        </label>
                    </div>
                </div>

                <!-- Notice Custom Text -->
                <div class="bg-gray-50 dark:bg-slate-900/60 p-6 rounded-2xl border border-gray-200 dark:border-slate-700/70 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">
                            Custom Maintenance Notice Title (বাংলা / English)
                        </label>
                        <input type="text" name="maintenance_notice_title" value="{{ $settings['maintenance_notice_title'] ?? 'সিস্টেম মেইনটেন্যান্স চলছে' }}" placeholder="সিস্টেম মেইনটেন্যান্স চলছে / Under Maintenance"
                            class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-rose-400 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-slate-300 mb-1.5">
                            Custom Maintenance Notice Details
                        </label>
                        <textarea name="maintenance_notice" rows="3"
                            class="w-full bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs text-gray-900 dark:text-white rounded-xl p-3 focus:ring-2 focus:ring-rose-400 focus:outline-none"
                            placeholder="উন্নত পারফরম্যান্স ও সর্বাধুনিক সিকিউরিটি আপগ্রেডের জন্য আমাদের প্ল্যাটফর্ম সাময়িক মেইনটেন্যান্সে রয়েছে। খুব শীঘ্রই সম্পূর্ণ সেবা পুনরায় চালু করা হবে।">{{ $settings['maintenance_notice'] ?? '' }}</textarea>
                        <span class="text-[11px] text-gray-500 dark:text-slate-400 mt-1 block">Displayed on the 503 maintenance page when maintenance mode is active.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Bottom Action Bar -->
        <div class="sticky bottom-4 z-30 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md p-4 rounded-2xl border border-gray-200 dark:border-slate-700/80 shadow-2xl flex items-center justify-between flex-wrap gap-4 mt-8">
            <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-slate-400 font-bold">
                <i class="fa-solid fa-circle-check text-emerald-500"></i>
                <span>Changes will be applied instantly to the live platform upon saving.</span>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="px-7 py-3 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 font-black text-xs rounded-xl shadow-lg shadow-amber-400/20 hover:shadow-amber-400/30 transition flex items-center gap-2 cursor-pointer active:scale-95">
                    <i class="fa-solid fa-floppy-disk text-sm"></i>
                    <span>Save System Settings & Branding</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function togglePasswordVisibility(fieldId, btn) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    const icon = btn.querySelector('i');
    if (field.type === 'password') {
        field.type = 'text';
        if (icon) {
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    } else {
        field.type = 'password';
        if (icon) {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
}

function runTelegramConnectionTest() {
    const btn = document.getElementById('btnTestTelegram');
    const btnText = document.getElementById('btnTestTelegramText');
    const btnIcon = document.getElementById('btnTestTelegramIcon');
    const botTokenInput = document.getElementById('telegram_bot_token');
    const chatIdInput = document.getElementById('telegram_chat_id');

    const botToken = botTokenInput ? botTokenInput.value.trim() : '';
    const chatId = chatIdInput ? chatIdInput.value.trim() : '';

    if (btn) btn.disabled = true;
    if (btnText) btnText.textContent = 'Testing Connection...';
    if (btnIcon) {
        btnIcon.className = 'fa-solid fa-spinner fa-spin text-sm';
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]') 
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
        : '';

    fetch('{{ route('admin.settings.telegram-test') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
            bot_token: botToken,
            chat_id: chatId
        })
    })
    .then(res => res.json())
    .then(data => {
        if (btn) btn.disabled = false;
        if (btnText) btnText.textContent = 'Send Test Alert';
        if (btnIcon) btnIcon.className = 'fa-brands fa-telegram text-sm';

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Telegram Alert Sent!',
                text: data.message || 'Test message was successfully delivered to your Telegram chat.',
                customClass: { popup: 'swal2-dark-popup' }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Connection Failed',
                text: data.message || 'Could not send test message to Telegram.',
                customClass: { popup: 'swal2-dark-popup' }
            });
        }
    })
    .catch(err => {
        if (btn) btn.disabled = false;
        if (btnText) btnText.textContent = 'Send Test Alert';
        if (btnIcon) btnIcon.className = 'fa-brands fa-telegram text-sm';

        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: 'Could not connect to the server: ' + (err.message || err),
            customClass: { popup: 'swal2-dark-popup' }
        });
    });
}

function runSmsConnectionTest() {
    const btn = document.getElementById('btnTestSms');
    const btnText = document.getElementById('btnTestSmsText');
    const btnIcon = document.getElementById('btnTestSmsIcon');
    const phoneInput = document.getElementById('sms_test_phone');
    const gatewaySelect = document.getElementById('sms_test_gateway');

    const phone = phoneInput ? phoneInput.value.trim() : '';
    const gateway = gatewaySelect ? gatewaySelect.value : 'auto';

    if (!phone) {
        Swal.fire({
            icon: 'warning',
            title: 'Phone Number Required',
            text: 'অনুগ্রহ করে টেস্ট করার জন্য একটি বৈধ মোবাইল নম্বর লিখুন (যেমন: 017XXXXXXXX)।',
            customClass: { popup: 'swal2-dark-popup' }
        });
        if (phoneInput) phoneInput.focus();
        return;
    }

    if (btn) btn.disabled = true;
    if (btnText) btnText.textContent = 'Sending SMS...';
    if (btnIcon) btnIcon.className = 'fa-solid fa-spinner fa-spin text-sm';

    const csrfToken = document.querySelector('meta[name="csrf-token"]') 
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
        : '';

    fetch('{{ route('admin.settings.sms-test') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
            phone: phone,
            gateway: gateway
        })
    })
    .then(res => res.json())
    .then(data => {
        if (btn) btn.disabled = false;
        if (btnText) btnText.textContent = 'Send Test SMS';
        if (btnIcon) btnIcon.className = 'fa-solid fa-paper-plane text-sm';

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'SMS Sent Successfully!',
                html: `<div class="text-left space-y-2 text-xs">
                    <p><strong>Gateway Used:</strong> <span class="text-emerald-400 font-bold">${data.gateway_used || 'Active Gateway'}</span></p>
                    <p><strong>Response:</strong> ${data.message || 'SMS successfully delivered.'}</p>
                </div>`,
                customClass: { popup: 'swal2-dark-popup' }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'SMS Delivery Failed',
                html: `<div class="text-left space-y-2 text-xs">
                    <p><strong>Gateway Attempted:</strong> <span class="text-rose-400 font-bold">${data.gateway_used || 'Active Gateway'}</span></p>
                    <p><strong>Error:</strong> ${data.error || data.message || 'Could not deliver test SMS.'}</p>
                </div>`,
                customClass: { popup: 'swal2-dark-popup' }
            });
        }
    })
    .catch(err => {
        if (btn) btn.disabled = false;
        if (btnText) btnText.textContent = 'Send Test SMS';
        if (btnIcon) btnIcon.className = 'fa-solid fa-paper-plane text-sm';

        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: 'Could not connect to the server: ' + (err.message || err),
            customClass: { popup: 'swal2-dark-popup' }
        });
    });
}

function querySmsBalance(gateway, btn) {
    if (!gateway) return;

    const originalContent = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i> <span>Checking...</span>';
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]') 
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') 
        : '';

    fetch('{{ route('admin.settings.sms-balance') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
            gateway: gateway
        })
    })
    .then(res => res.json())
    .then(data => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalContent;
        }

        const badgeId = 'badge_balance_' + gateway;
        const badge = document.getElementById(badgeId);

        if (data.success) {
            const displayBalance = data.balance !== null && data.balance !== undefined ? data.balance : 'N/A';
            if (badge) {
                badge.textContent = 'Balance: ' + displayBalance;
                badge.classList.remove('hidden');
            }

            let detailHtml = `<div class="text-left space-y-2 text-xs">
                <p><strong>Gateway:</strong> <span class="font-bold text-white">${data.gateway || gateway}</span></p>
                <p><strong>Current Balance:</strong> <span class="text-emerald-400 font-mono font-bold text-sm">${displayBalance}</span></p>`;
            
            if (data.masked_balance) {
                detailHtml += `<p><strong>Masking Balance:</strong> <span class="text-sky-400 font-mono">${data.masked_balance}</span></p>`;
            }
            if (data.non_masked_balance) {
                detailHtml += `<p><strong>Non-Masking Balance:</strong> <span class="text-teal-400 font-mono">${data.non_masked_balance}</span></p>`;
            }
            detailHtml += `</div>`;

            Swal.fire({
                icon: 'success',
                title: 'SMS Balance Retrieved',
                html: detailHtml,
                customClass: { popup: 'swal2-dark-popup' }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Balance Check Failed',
                html: `<div class="text-left space-y-2 text-xs">
                    <p><strong>Gateway:</strong> <span class="text-rose-400 font-bold">${data.gateway || gateway}</span></p>
                    <p><strong>Error:</strong> ${data.error || data.message || 'Could not retrieve SMS balance.'}</p>
                </div>`,
                customClass: { popup: 'swal2-dark-popup' }
            });
        }
    })
    .catch(err => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalContent;
        }

        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: 'Could not connect to the server: ' + (err.message || err),
            customClass: { popup: 'swal2-dark-popup' }
        });
    });
}
</script>
@endpush
