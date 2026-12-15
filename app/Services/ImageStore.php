<?php

namespace App\Services;

/** Turns an uploaded base64 image into a resized WebP inside public/img/{brand}. */
class ImageStore
{
    /** @return string|null error message, or null when the file was saved */
    public static function saveWebp(string $base64, string $file, int $maxSide = 900): ?string
    {
        if (! preg_match('/^[a-z0-9-]+\.webp$/', $file)) {
            return 'Nama file gambar tidak valid.';
        }
        $raw = base64_decode(preg_replace('#^data:image/\w+;base64,#', '', $base64), true);
        if ($raw === false || strlen($raw) > 3 * 1024 * 1024) {
            return 'Gambar bukan base64 yang valid atau lebih dari 3 MB.';
        }
        $info = @getimagesizefromstring($raw);
        if (! $info || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 40_000_000) {
            return 'Format harus PNG, JPG, atau WebP dengan ukuran wajar.';
        }
        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return 'Gambar tidak bisa dibaca.';
        }

        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, $maxSide / max($w, $h));
        $dst = imagecreatetruecolor(max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);

        $dir = public_path('img/'.config('brand.key'));
        if (! is_dir($dir) || ! imagewebp($dst, $dir.'/'.$file, 85)) {
            return 'Gagal menyimpan gambar.';
        }
        @chmod($dir.'/'.$file, 0664);

        return null;
    }
}
