@props([
    'id',
    'title' => '',
])

<div id="{{ $id }}" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
    <div class="bg-slate-900 border border-amber-500/40 rounded-2xl p-6 w-full max-w-md shadow-2xl relative animate-in fade-in zoom-in-95 duration-200">
        <button onclick="document.getElementById('{{ $id }}').style.display='none'" class="absolute top-4 right-4 text-slate-400 hover:text-white text-xl font-bold">&times;</button>
        @if($title)
            <h3 class="text-amber-400 font-bold text-lg text-center mb-4">{{ $title }}</h3>
        @endif
        <div>
            {{ $slot }}
        </div>
    </div>
</div>
