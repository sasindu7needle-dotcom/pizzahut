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
    public static function store(UploadedFile $file, string $folder, ?int $maxSide = null): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $name = Str::random(24).'.'.$ext;

        $path = $file->storeAs('uploads/'.trim($folder, '/'), $name, 'public');

        if ($maxSide) {
            static::shrink(Storage::disk('public')->path($path), $maxSide);
        }

        return $path;
    }

    /**
     * Scale a PNG/JPEG/WebP down in place so its longest side is at most
     * $maxSide px. Big photos used as falling sprites are costly to fetch and
     * decode mid-round. Files GD cannot read (SVG, unsupported formats) are
     * left untouched. Returns true when the file was rewritten.
     */
    public static function shrink(string $absPath, int $maxSide): bool
    {
        $info = @getimagesize($absPath);
        if (! $info || max($info[0], $info[1]) <= $maxSide) {
            return false;
        }

        [$w, $h, $type] = $info;
        [$load, $save] = match ($type) {
            IMAGETYPE_PNG => ['imagecreatefrompng', fn ($img) => imagepng($img, $absPath, 9)],
            IMAGETYPE_JPEG => ['imagecreatefromjpeg', fn ($img) => imagejpeg($img, $absPath, 85)],
            IMAGETYPE_WEBP => ['imagecreatefromwebp', fn ($img) => imagewebp($img, $absPath, 85)],
            default => [null, null],
        };
        if (! $load || ! function_exists($load) || ! ($src = @$load($absPath))) {
            return false;
        }

        $ratio = $maxSide / max($w, $h);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $ok = (bool) $save($dst);
        imagedestroy($src);
        imagedestroy($dst);

        return $ok;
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
