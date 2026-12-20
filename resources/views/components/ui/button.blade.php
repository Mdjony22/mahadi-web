@props([
    'type' => 'button',
    'variant' => 'primary', // primary, success, danger, secondary
    'size' => 'md',
    'icon' => null,
])

@php
    $baseClass = 'font-bold rounded-lg transition-all flex items-center justify-center gap-2 cursor-pointer shadow-md active:translate-y-0.5 border';
    $variants = [
        'primary' => 'bg-gradient-to-r from-amber-500 to-amber-600 text-black border-amber-300 hover:from-amber-400 hover:to-amber-500',
        'success' => 'bg-gradient-to-r from-emerald-500 to-emerald-600 text-white border-emerald-400 hover:from-emerald-400 hover:to-emerald-500',
        'danger' => 'bg-gradient-to-r from-rose-500 to-rose-600 text-white border-rose-400 hover:from-rose-400 hover:to-rose-500',
        'secondary' => 'bg-slate-800 text-slate-200 border-slate-700 hover:bg-slate-700',
    ];
    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-6 py-3 text-base',
    ];
    $classes = $baseClass . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    @if($icon)
        <span>{{ $icon }}</span>
    @endif
    <span>{{ $slot }}</span>
</button>
