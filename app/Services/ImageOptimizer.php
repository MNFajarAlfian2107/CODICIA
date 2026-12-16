<?php

namespace App\Services;

/**
 * Membuat varian WebP responsif ("nama-400.webp", "nama-800.webp", ...) di samping
 * gambar asli. Varian inilah yang dipakai halaman toko, sehingga ukuran gambar
 * turun drastis (mis. PNG 2,8 MB -> WebP ~40 KB) dan skor PageSpeed naik.
 */
class ImageOptimizer
{
    public const WIDTHS = [400, 800, 1200, 1600];

    public static function available(): bool
    {
        return function_exists('imagewebp') && function_exists('imagecreatetruecolor');
    }

    /** @return string[] path file varian yang berhasil dibuat */
    public static function variants(string $file, int $quality = 78): array
    {
        if (!self::available() || !is_file($file)) {
            return [];
        }

        $info = @getimagesize($file);
        if (!$info) {
            return [];
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            default => false,
        };
        if (!$src) {
            return [];
        }

        [$w, $h] = $info;
        $base = preg_replace('/\.[A-Za-z0-9]+$/', '', $file);
        $made = [];

        // Lebar yang diizinkan: semua ukuran <= lebar asli, plus ukuran asli bila lebih kecil dari 400.
        $widths = array_values(array_filter(self::WIDTHS, fn ($x) => $x <= $w));
        if ($w < 800 && !in_array($w, $widths, true)) {
            $widths[] = $w;   // gambar kecil: sertakan lebar aslinya agar tetap tajam
            sort($widths);
        }

        foreach ($widths as $tw) {
            $th = (int) round($h * $tw / $w);
            $dst = imagecreatetruecolor($tw, $th);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);

            $out = $base . '-' . $tw . '.webp';
            if (imagewebp($dst, $out, $quality)) {
                $made[] = $out;
            }
            imagedestroy($dst);
        }
        imagedestroy($src);

        return $made;
    }
}
