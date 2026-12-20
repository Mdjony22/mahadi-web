@props([
    'type' => 'success', // success, error, info
    'message' => '',
])

@if($message)
    <div id="toast-notification" class="fixed bottom-20 left-1/2 -translate-x-1/2 z-50 px-6 py-3 rounded-full text-sm font-bold shadow-2xl transition-all duration-300 border flex items-center gap-2.5 {{ $type === 'success' ? 'bg-slate-900 border-emerald-500 text-emerald-400' : 'bg-slate-900 border-rose-500 text-rose-400' }}">
        <i class="{{ $type === 'success' ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-xmark' }}"></i>
        <span>{{ $message }}</span>
    </div>

    <script>
        setTimeout(() => {
            const toast = document.getElementById('toast-notification');
            if(toast) toast.style.opacity = '0';
        }, 4000);
    </script>
@endif
