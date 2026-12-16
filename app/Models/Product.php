<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $guarded = ['id'];

    public const CATEGORIES = [
        'T-Shirts' => 'Kaos',
        'Pants' => 'Celana',
        'Hoodies' => 'Hoodie',
        'Sweaters' => 'Sweater',
        'Accessories' => 'Aksesoris',
    ];

    private static array $imageCache = [];

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function sizeOptions()
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->sizes))));
    }

    /** Lokasi file asli di disk + URL publiknya; null jika gambar eksternal. */
    private function imageLocation(): array
    {
        $image = trim((string) $this->image);

        if ($image === '') {
            return [public_path('assets/img/category-tees.jpg'), asset('assets/img/category-tees.jpg')];
        }

        if (str_starts_with($image, 'storage/') || str_starts_with($image, 'products/')) {
            $rel = str_starts_with($image, 'storage/') ? substr($image, 8) : $image;

            return [Storage::disk('public')->path($rel), Storage::disk('public')->url($rel)];
        }

        if (preg_match('~^https?://~i', $image)) {
            return [null, $image];
        }

        return [public_path(ltrim($image, '/')), asset(ltrim($image, '/'))];
    }

    /** URL gambar asli (dipertahankan agar kompatibel). */
    public function imageUrl(): string
    {
        return $this->imageLocation()[1];
    }

    /**
     * Data <img> responsif: src, srcset, width, height.
     * Memakai varian WebP bila ada, jika tidak jatuh ke gambar asli.
     */
    public function imageData(): array
    {
        $key = (string) $this->image;
        if (isset(self::$imageCache[$key])) {
            return self::$imageCache[$key];
        }

        [$file, $url] = $this->imageLocation();
        $data = ['src' => $url, 'srcset' => null, 'width' => null, 'height' => null];

        if ($file) {
            $base = preg_replace('/\.[A-Za-z0-9]+$/', '', $file);
            $urlBase = preg_replace('/\.[A-Za-z0-9]+$/', '', $url);
            $set = [];
            foreach (glob($base . '-*.webp') ?: [] as $variant) {
                if (preg_match('/-(\d+)\.webp$/', $variant, $m)) {
                    $set[(int) $m[1]] = $urlBase . '-' . $m[1] . '.webp';
                }
            }
            ksort($set);

            if ($set) {
                // Gambar default: varian terbesar yang tidak melebihi 800px.
                $fit = array_filter(array_keys($set), fn ($w) => $w <= 800);
                $pickW = $fit ? max($fit) : min(array_keys($set));
                $pick = $set[$pickW];
                $dim = @getimagesize($base . '-' . $pickW . '.webp');

                $data = [
                    'src' => $pick,
                    'srcset' => implode(', ', array_map(fn ($w, $u) => $u . ' ' . $w . 'w', array_keys($set), $set)),
                    'width' => $dim[0] ?? null,
                    'height' => $dim[1] ?? null,
                ];
            } elseif ($dim = @getimagesize($file)) {
                $data['width'] = $dim[0];
                $data['height'] = $dim[1];
            }
        }

        return self::$imageCache[$key] = $data;
    }
}
