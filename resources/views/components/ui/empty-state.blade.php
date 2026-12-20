@props([
    'title' => 'কোনো তথ্য পাওয়া যায়নি',
    'subtitle' => 'বর্তমানে কোনো রেকর্ড বা ডেটা উপস্থিত নেই।',
    'icon' => 'fa-folder-open',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center p-8 text-center bg-slate-900/50 rounded-2xl border border-slate-800 my-4']) }}>
    <div class="w-12 h-12 rounded-2xl bg-amber-400/10 text-amber-400 flex items-center justify-center text-2xl mb-3">
        @if(str_starts_with($icon, 'fa-') || str_starts_with($icon, 'fa '))
            <i class="{{ str_starts_with($icon, 'fa-') ? 'fa-solid ' . $icon : $icon }}"></i>
        @else
            <span>{{ $icon }}</span>
        @endif
    </div>
    <h4 class="text-slate-200 font-bold text-base mb-1">{{ $title }}</h4>
    <p class="text-slate-400 text-xs max-w-xs">{{ $subtitle }}</p>
    @if(isset($action))
        <div class="mt-4">{{ $action }}</div>
    @endif
</div>
