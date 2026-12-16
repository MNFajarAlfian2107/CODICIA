<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Mengubah nama lokasi (kota/kecamatan) menjadi koordinat untuk peta lacak paket.
 * Memakai OpenStreetMap Nominatim. Hasil disimpan lama di cache karena Nominatim
 * membatasi 1 permintaan per detik dan mewajibkan User-Agent yang jelas.
 */
class GeocodeService
{
    /** @return array{lat: float, lng: float}|null */
    public static function locate(?string $query): ?array
    {
        $query = trim((string) $query);

        if ($query === '') {
            return null;
        }

        $key = 'geocode:' . md5(Str::lower($query));

        if (Cache::has($key)) {
            return Cache::get($key) ?: null; // false = gagal baru-baru ini, jangan dicoba terus
        }

        try {
            $res = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => config('app.name', 'CODICIA') . '/1.0 (' . config('app.url') . ')',
                    'Accept-Language' => 'id',
                ])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query . ', Indonesia',
                    'format' => 'json',
                    'limit' => 1,
                    'countrycodes' => 'id',
                ]);

            $row = $res->successful() ? $res->json(0) : null;

            if (is_array($row) && isset($row['lat'], $row['lon'])) {
                $point = ['lat' => (float) $row['lat'], 'lng' => (float) $row['lon']];
                Cache::put($key, $point, now()->addDays(30));

                return $point;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        Cache::put($key, false, now()->addMinutes(10));

        return null;
    }
}
