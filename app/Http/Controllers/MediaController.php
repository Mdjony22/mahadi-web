<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $query = MediaFile::with('uploader');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where('original_name', 'like', "%{$search}%");
        }

        $files = $query->latest()->paginate(24)->withQueryString();
        $serverMaxKb = $this->resolveEffectiveMaxUploadKb();

        return view('admin.media.index', compact('files', 'serverMaxKb'));
    }

    /**
     * Resolve effective max upload size in KB constrained by PHP ini limits and app limit (5MB).
     */
    private function resolveEffectiveMaxUploadKb(): int
    {
        $toBytes = static function (string|false $val): int {
            if ($val === false || $val === '') {
                return 0;
            }
            $val = trim($val);
            $last = strtolower(substr($val, -1));
            $num = (int) $val;
            return match ($last) {
                'g' => $num * 1024 * 1024 * 1024,
                'm' => $num * 1024 * 1024,
                'k' => $num * 1024,
                default => $num,
            };
        };

        $uploadBytes = $toBytes(ini_get('upload_max_filesize'));
        $postBytes = $toBytes(ini_get('post_max_size'));
        $limits = array_filter([$uploadBytes, $postBytes], fn (int $b) => $b > 0);
        $phpLimitKb = !empty($limits) ? (int) floor(min($limits) / 1024) : 5120;

        return max(1, min(5120, $phpLimitKb));
    }

    public function upload(Request $request)
    {
        // Surface clear PHP-level upload failure reasons (e.g., upload_max_filesize exceeded)
        if (isset($_FILES['file']['error']) && $_FILES['file']['error'] !== UPLOAD_ERR_OK && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $code = (int) $_FILES['file']['error'];
            $msg = match ($code) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Image file exceeds the server upload limit (' . $this->resolveEffectiveMaxUploadKb() . ' KB max). Please compress or choose a smaller image.',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Please try again.',
                UPLOAD_ERR_NO_TMP_DIR => 'Server error: missing temporary upload directory.',
                UPLOAD_ERR_CANT_WRITE => 'Server error: failed to write uploaded file to disk.',
                default => 'File upload aborted by PHP extension or server configuration.',
            };

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg, 'errors' => ['file' => [$msg]]], 422);
            }
            return redirect()->back()->withErrors(['file' => $msg])->with('error', $msg);
        }

        $maxKb = 5120;
        $request->validate([
            'file' => 'required|file|mimes:jpeg,png,jpg,gif,webp,bmp,ico|max:' . $maxKb,
        ], [
            'file.required' => 'Please select an image file to upload.',
            'file.mimes' => 'Only JPG, JPEG, PNG, GIF, WEBP, BMP, or ICO image files are supported.',
            'file.max' => 'Image size must not exceed 5 MB.',
        ]);

        if (!$request->hasFile('file') || !$request->file('file')->isValid()) {
            $msg = 'Invalid or corrupted upload payload.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $file = $request->file('file');
        $ext = \App\Support\SafeUpload::imageExtension($file);
        $filename = time() . '_' . Str::random(8) . '.' . $ext;
        $filesize = (int) ($file->getSize() ?: 0);

        $disk = Storage::disk('public');
        if (!$disk->exists('uploads/media')) {
            $disk->makeDirectory('uploads/media');
        }

        $path = $disk->putFileAs('uploads/media', $file, $filename);
        if (!$path || !$disk->exists($path)) {
            $msg = 'Failed to save uploaded image to storage disk.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 500);
            }
            return redirect()->back()->with('error', $msg);
        }

        // Mirror into public/storage/uploads/media when public/storage is not linked to storage/app/public
        $publicTarget = public_path('storage/' . $path);
        if (!file_exists($publicTarget)) {
            @mkdir(dirname($publicTarget), 0775, true);
            @copy($disk->path($path), $publicTarget);
        }

        $userId = (Auth::user() instanceof \App\Models\User) ? Auth::id() : null;

        $media = MediaFile::create([
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'filepath' => '/storage/' . $path,
            'file_type' => $ext,
            'filesize' => $filesize > 0 ? $filesize : (int) $disk->size($path),
            'uploaded_by' => $userId,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'File uploaded successfully!',
                'url' => url($media->filepath),
                'filepath' => $media->filepath,
                'media' => $media,
            ]);
        }

        return redirect()->back()->with('success', 'File uploaded successfully!');
    }

    public function destroy(Request $request, $id)
    {
        $media = MediaFile::findOrFail($id);

        $relativePath = ltrim(str_replace(['\\', '/storage/'], ['/', ''], (string) $media->filepath), '/');
        if ($relativePath !== '' && !str_contains($relativePath, '..')) {
            Storage::disk('public')->delete($relativePath);
            $publicMirror = public_path('storage/' . $relativePath);
            if (is_file($publicMirror) && !is_link(public_path('storage'))) {
                @unlink($publicMirror);
            }
        }

        $media->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Media file deleted!']);
        }

        return redirect()->back()->with('success', 'Media file deleted!');
    }
}
