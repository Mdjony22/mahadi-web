@props([
    'height' => 'h-10',
    'width' => 'w-full',
])

<div {{ $attributes->merge(['class' => "animate-pulse bg-slate-800/80 rounded-lg {$height} {$width}"]) }}></div>
