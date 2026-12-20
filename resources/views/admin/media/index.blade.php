@extends('layouts.admin')

@section('title', 'Media Manager')
@section('page_title', 'Media Library & Assets')
@section('page_description', 'Centralized media storage, file uploads, image assets and public URL copy utility.')

@section('content')
@php
    $effectiveMaxKb = isset($serverMaxKb) ? (int) $serverMaxKb : 2048;
@endphp
<div x-data="{
    uploadModal: {{ $errors->has('file') ? 'true' : 'false' }},
    uploading: false,
    uploadError: @js($errors->first('file') ?? ''),
    selectedName: '',
    selectedSizeKb: 0,
    previewUrl: '',
    maxKb: {{ $effectiveMaxKb }},
    copiedId: null,
    resetModal() {
        this.uploadModal = false;
        this.uploadError = '';
        this.selectedName = '';
        this.selectedSizeKb = 0;
        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = '';
    },
    onFileChange(e) {
        this.uploadError = '';
        const file = e.target.files[0];
        if (!file) {
            this.selectedName = '';
            this.selectedSizeKb = 0;
            this.previewUrl = '';
            return;
        }
        const allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/x-icon', 'image/vnd.microsoft.icon'];
        const extOk = /\.(jpe?g|png|gif|webp|bmp|ico)$/i.test(file.name);
        if (!allowed.includes(file.type) && !extOk) {
            this.uploadError = 'Unsupported format. Please select JPG, PNG, GIF, WEBP, BMP, or ICO.';
            e.target.value = '';
            return;
        }
        this.selectedName = file.name;
        this.selectedSizeKb = Math.round(file.size / 1024);
        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = URL.createObjectURL(file);
    },
    async compressIfNeeded(file) {
        const limitBytes = Math.min(this.maxKb, 5120) * 1024;
        if (file.size <= limitBytes || file.type === 'image/gif' || file.type === 'image/x-icon') {
            return file;
        }
        // Automatically downscale/re-encode oversized raster images so uploads succeed within PHP ini limits
        const bitmap = await createImageBitmap(file);
        let scale = Math.min(1, Math.sqrt((limitBytes * 0.85) / file.size));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const ctx = canvas.getContext('2d');
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const outType = file.type === 'image/png' ? 'image/webp' : 'image/jpeg';
        const outExt = outType === 'image/webp' ? '.webp' : '.jpg';
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, outType, 0.85));
        if (!blob || blob.size >= file.size) {
            return file;
        }
        const baseName = file.name.replace(/\.[^.]+$/, '');
        return new File([blob], baseName + outExt, { type: outType });
    },
    async submitUpload(e) {
        this.uploadError = '';
        const input = this.$refs.fileInput;
        if (!input || !input.files.length) {
            this.uploadError = 'Please select an image file first.';
            return;
        }
        this.uploading = true;
        try {
            const rawFile = input.files[0];
            const uploadFile = await this.compressIfNeeded(rawFile);
            if (uploadFile.size > 5120 * 1024) {
                this.uploadError = 'Image is larger than 5MB even after optimization. Please choose a smaller file.';
                this.uploading = false;
                return;
            }
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('file', uploadFile);
            const res = await fetch('{{ route('admin.media.upload') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            });
            if (res.status === 413) {
                this.uploadError = 'Server rejected file: size exceeds PHP post/upload limit (' + this.maxKb + ' KB).';
                return;
            }
            const data = await res.json().catch(() => null);
            if (!res.ok || !data || !data.success) {
                const firstErr = data?.errors?.file?.[0] || data?.message || ('Upload failed (HTTP ' + res.status + ').');
                this.uploadError = firstErr;
                return;
            }
            window.location.reload();
        } catch (err) {
            this.uploadError = 'Network error while uploading image. Please try again.';
        } finally {
            this.uploading = false;
        }
    },
    copyUrl(id, url) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url);
        } else {
            const tmp = document.createElement('input');
            tmp.value = url;
            document.body.appendChild(tmp);
            tmp.select();
            document.execCommand('copy');
            tmp.remove();
        }
        this.copiedId = id;
        setTimeout(() => { if (this.copiedId === id) this.copiedId = null; }, 1800);
    }
}">

    @if(session('success'))
        <div class="mb-4 p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-500 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-500 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-500 text-xs font-bold">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <form method="GET" class="flex items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search image name..." class="bg-white dark:bg-slate-800 text-xs px-4 py-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-400">
            <button type="submit" class="px-4 py-2.5 bg-slate-800 dark:bg-slate-700 text-white text-xs font-bold rounded-xl hover:bg-slate-700">Search</button>
        </form>

        <button type="button" @click="uploadModal = true; uploadError = ''" class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow transition flex items-center justify-center gap-2 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Upload Media Asset
        </button>
    </div>

    <!-- Media Assets Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-8">
        @forelse($files as $media)
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-sm overflow-hidden group">
                <div class="h-32 bg-slate-900 flex items-center justify-center overflow-hidden relative">
                    <img src="{{ asset(ltrim($media->filepath, '/')) }}"
                         alt="{{ $media->original_name }}"
                         loading="lazy"
                         onerror="this.onerror=null; this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    <div class="hidden flex-col items-center justify-center text-slate-500 text-[10px] px-2 text-center">
                        <i class="fa-regular fa-image text-xl mb-1 opacity-60"></i>
                        <span class="truncate max-w-full">Missing File</span>
                    </div>
                </div>
                <div class="p-3">
                    <div class="font-bold text-xs text-gray-900 dark:text-white truncate" title="{{ $media->original_name }}">{{ $media->original_name }}</div>
                    <div class="text-[10px] text-gray-400 mt-0.5">{{ number_format($media->filesize / 1024, 1) }} KB</div>
                    
                    <div class="mt-3 flex items-center gap-2">
                        <button type="button" @click="copyUrl({{ $media->id }}, '{{ url(ltrim($media->filepath, '/')) }}')" class="flex-1 py-1.5 bg-amber-400/10 text-amber-500 rounded-lg text-[10px] font-bold hover:bg-amber-400 hover:text-slate-950 transition text-center cursor-pointer">
                            <span x-text="copiedId === {{ $media->id }} ? 'Copied!' : 'Copy URL'">Copy URL</span>
                        </button>
                        <form action="{{ route('admin.media.destroy', $media->id) }}" method="POST" onsubmit="return confirm('Delete media file?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 bg-rose-500/10 text-rose-500 rounded-lg hover:bg-rose-500 hover:text-white transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center text-gray-400 text-xs">
                No media assets uploaded yet. Click "Upload Media Asset" above to add images.
            </div>
        @endforelse
    </div>

    <div class="mb-6">
        {{ $files->links() }}
    </div>

    <!-- Upload File Modal -->
    <div x-show="uploadModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="if(!uploading) resetModal()" class="bg-white dark:bg-slate-800 rounded-2xl max-w-md w-full p-6 border border-gray-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-black text-gray-900 dark:text-white">Upload Asset</h3>
                <button type="button" @click="if(!uploading) resetModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white text-sm cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form action="{{ route('admin.media.upload') }}" method="POST" enctype="multipart/form-data" @submit.prevent="submitUpload($event)" class="space-y-4">
                @csrf
                <template x-if="uploadError">
                    <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-500 text-xs font-semibold" x-text="uploadError"></div>
                </template>
                <div class="border-2 border-dashed border-gray-300 dark:border-slate-700 rounded-2xl p-6 text-center bg-gray-50 dark:bg-slate-900">
                    <template x-if="previewUrl">
                        <div class="mb-3">
                            <img :src="previewUrl" alt="Preview" class="max-h-32 mx-auto rounded-xl object-contain border border-gray-200 dark:border-slate-700">
                            <p class="text-[11px] font-bold text-gray-600 dark:text-slate-300 mt-1.5 truncate" x-text="selectedName + ' (' + selectedSizeKb + ' KB)'"></p>
                        </div>
                    </template>
                    <input type="file" name="file" x-ref="fileInput" accept="image/jpeg,image/png,image/gif,image/webp,image/bmp,image/x-icon,.jpg,.jpeg,.png,.gif,.webp,.bmp,.ico" required @change="onFileChange($event)" class="block w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-400 file:text-slate-950 hover:file:bg-amber-500 cursor-pointer">
                    <p class="text-[11px] text-gray-400 mt-2">Supports JPG, JPEG, PNG, GIF, WEBP, BMP, ICO up to 5MB</p>
                    <p class="text-[10px] text-gray-400/80 mt-0.5">Server direct limit: {{ number_format($effectiveMaxKb / 1024, 1) }}MB (larger images are auto-optimized)</p>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" :disabled="uploading" @click="resetModal()" class="px-4 py-2 bg-gray-200 dark:bg-slate-700 text-xs font-bold rounded-xl disabled:opacity-50 cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="uploading" class="px-5 py-2 bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold text-xs rounded-xl shadow disabled:opacity-60 flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-spinner fa-spin" x-show="uploading" style="display: none;"></i>
                        <span x-text="uploading ? 'Uploading...' : 'Upload File'">Upload File</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
