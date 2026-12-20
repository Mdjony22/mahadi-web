<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Derives a stored file extension from the file's detected content type,
 * never from the client-supplied filename, and only for allowed image types.
 * Prevents uploads such as "image.html" or "image.svg" being served as active content.
 */
class SafeUpload
{
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'ico'];

    public static function imageExtension(UploadedFile $file, string $field = 'file'): string
    {
        $ext = strtolower((string) $file->extension());

        if (!in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                $field => 'Only JPG, PNG, GIF, WEBP, BMP or ICO image files are allowed.',
            ]);
        }

        return $ext === 'jpeg' ? 'jpg' : $ext;
    }
}
