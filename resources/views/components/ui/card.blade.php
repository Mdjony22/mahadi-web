@props([
    'title' => null,
])

<div {{ $attributes->merge(['class' => 'bg-slate-900/80 backdrop-blur-md border border-slate-700/60 rounded-2xl p-5 shadow-xl']) }}>
    @if($title)
        <h3 class="text-amber-400 font-bold text-base mb-3 pb-2 border-b border-slate-800 flex items-center justify-between">
            <span>{{ $title }}</span>
            @if(isset($action))
                <div>{{ $action }}</div>
            @endif
        </h3>
    @endif
    <div>
        {{ $slot }}
    </div>
</div>
