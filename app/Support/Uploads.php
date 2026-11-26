<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Admin uploads on the "public" disk, always under uploads/… so media_url()
 * can tell them apart from files shipped in public/.
 */
class Uploads
{
    public static function store(UploadedFile $file, string $folder): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $name = Str::random(24).'.'.$ext;

        return $file->storeAs('uploads/'.trim($folder, '/'), $name, 'public');
    }

    /** Delete a previous upload. Files shipped in public/ are never touched. */
    public static function delete(?string $path): void
    {
        if ($path && Str::startsWith($path, 'uploads/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Brand logos are usually SVG. Reject SVGs that could run script when the
     * file is opened directly (it is served from our own origin).
     */
    public static function assertSafeSvg(UploadedFile $file, string $field): void
    {
        if (strtolower($file->getClientOriginalExtension()) !== 'svg') {
            return;
        }

        $svg = (string) file_get_contents($file->getRealPath());

        if (preg_match('/<script|<foreignObject|\son[a-z]+\s*=|javascript:|<iframe|<embed|<object/i', $svg)) {
            throw ValidationException::withMessages([$field => 'This SVG contains scripts or embedded content and was rejected.']);
        }
    }
}
