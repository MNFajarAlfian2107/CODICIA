<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Integrasi RajaOngkir (Komerce):
 * - mencari zona resmi (provinsi, kota, kecamatan, kode pos) untuk tampilan lacak paket;
 * - melacak resi kurir asli (JNE, J&T, SiCepat, AnterAja).
 *
 * Semua pemanggilan di-cache dan gagal dengan aman (mengembalikan null atau daftar kosong),
 * sehingga halaman tetap berjalan walau API sedang bermasalah.
 */
class RajaOngkirService
{
    public static function configured(): bool
    {
        return filled(config('rajaongkir.api_key'));
    }

    private static function client()
    {
        return Http::baseUrl(rtrim((string) config('rajaongkir.base_url'), '/'))
            ->withHeaders([
                'key' => (string) config('rajaongkir.api_key'),
                'Accept' => 'application/json',
            ])
            ->timeout((int) config('rajaongkir.timeout', 15))
            ->connectTimeout(5);
    }

    /**
     * Cari destinasi domestik berdasarkan kata kunci (nama kota, kecamatan, atau kode pos).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function searchDestinations(string $keyword, int $limit = 15): array
    {
        $keyword = trim($keyword);

        if (!self::configured() || mb_strlen($keyword) < 2) {
            return [];
        }

        $key = 'rajaongkir:dest:' . md5(Str::lower($keyword) . '|' . $limit);

        if (Cache::has($key)) {
            return Cache::get($key, []);
        }

        try {
            $res = self::client()->get('/destination/domestic-destination', [
                'search' => $keyword,
                'limit' => $limit,
                'offset' => 0,
            ]);

            if (!$res->successful()) {
                logger()->warning('RajaOngkir: pencarian destinasi gagal', ['status' => $res->status()]);

                return [];
            }

            $items = array_values(array_filter((array) $res->json('data', []), 'is_array'));
            Cache::put($key, $items, now()->addDays(7));

            return $items;
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    /**
     * Tentukan zona resmi RajaOngkir untuk sebuah kota (dan kode pos bila tersedia).
     *
     * @return array{id: mixed, label: string, geo: string, province: string, city: string, district: string, zip: ?string, verified: bool}|null
     */
    public static function resolveZone(string $city, ?string $postalCode = null): ?array
    {
        $city = trim($city);

        if ($city === '') {
            return null;
        }

        // 1) Kode pos adalah pencocokan paling akurat.
        if ($postalCode && preg_match('/^\d{5}$/', $postalCode)) {
            foreach (self::searchDestinations($postalCode) as $item) {
                if ((string) ($item['zip_code'] ?? '') === $postalCode) {
                    return self::zoneFrom($item);
                }
            }
        }

        // 2) Cocokkan nama kota: cocok persis dulu, baru yang mengandung nama.
        $wanted = self::normalizeCity($city);
        $items = self::searchDestinations($city);

        foreach ($items as $item) {
            if (self::normalizeCity((string) ($item['city_name'] ?? '')) === $wanted) {
                return self::zoneFrom($item);
            }
        }

        foreach ($items as $item) {
            if (Str::contains(self::normalizeCity((string) ($item['city_name'] ?? '')), $wanted)) {
                return self::zoneFrom($item);
            }
        }

        return null;
    }

    /** Ubah satu hasil pencarian RajaOngkir menjadi zona yang siap ditampilkan. */
    public static function zoneFrom(array $item): array
    {
        $province = self::title($item['province_name'] ?? '');
        $city = self::title($item['city_name'] ?? '');
        $district = self::title($item['district_name'] ?? '');

        return [
            'id' => $item['id'] ?? null,
            'label' => implode(', ', array_filter([$city, $province])) ?: self::title($item['label'] ?? ''),
            'geo' => implode(', ', array_filter([$district, $city, $province])),
            'province' => $province,
            'city' => $city,
            'district' => $district,
            'zip' => isset($item['zip_code']) ? (string) $item['zip_code'] : null,
            'verified' => true,
        ];
    }

    /**
     * Lacak resi kurir asli lewat RajaOngkir.
     *
     * @return array{delivered: bool, status: ?string, courier: ?string, origin: ?string, destination: ?string, events: array<int, array{title: string, city: string, at: ?string}>}|null
     */
    public static function trackWaybill(string $awb, string $courier): ?array
    {
        $awb = strtoupper((string) preg_replace('/\s+/', '', $awb));
        $courier = Str::lower(trim($courier));

        if (!self::configured() || $awb === '' || $courier === '') {
            return null;
        }

        $key = 'rajaongkir:awb:' . $courier . ':' . $awb;

        if (Cache::has($key)) {
            return Cache::get($key);
        }

        try {
            $res = self::client()->post('/track/waybill?' . http_build_query(['awb' => $awb, 'courier' => $courier]));

            if (!$res->successful()) {
                logger()->warning('RajaOngkir: lacak resi gagal', ['status' => $res->status(), 'courier' => $courier]);

                return null;
            }

            $data = $res->json('data');

            if (!is_array($data)) {
                return null;
            }

            $summary = (array) ($data['summary'] ?? []);
            $events = [];

            foreach ((array) ($data['manifest'] ?? []) as $m) {
                if (!is_array($m)) {
                    continue;
                }

                $events[] = [
                    'title' => (string) ($m['manifest_description'] ?? 'Update'),
                    'city' => (string) ($m['city_name'] ?? ''),
                    'at' => self::parseWhen($m['manifest_date'] ?? null, $m['manifest_time'] ?? null),
                ];
            }

            // Terbaru di atas.
            usort($events, fn ($a, $b) => strcmp((string) $b['at'], (string) $a['at']));

            $result = [
                'delivered' => (bool) ($data['delivered'] ?? false),
                'status' => isset($summary['status']) ? (string) $summary['status'] : null,
                'courier' => isset($summary['courier_name']) ? (string) $summary['courier_name'] : null,
                'origin' => isset($summary['origin']) ? (string) $summary['origin'] : null,
                'destination' => isset($summary['destination']) ? (string) $summary['destination'] : null,
                'events' => $events,
            ];

            Cache::put($key, $result, now()->addMinutes(15));

            return $result;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** "KOTA SURABAYA" atau "Kab. Sidoarjo" menjadi "surabaya" / "sidoarjo" untuk dibandingkan. */
    private static function normalizeCity(string $name): string
    {
        $name = Str::lower(trim($name));
        $name = (string) preg_replace('/^(kota administrasi|kota|kabupaten|kab\.?)\s+/u', '', $name);

        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    private static function title(mixed $text): string
    {
        return Str::title(Str::lower(trim((string) $text)));
    }

    private static function parseWhen(mixed $date, mixed $time): ?string
    {
        if (!$date) {
            return null;
        }

        try {
            return Carbon::parse(trim((string) $date . ' ' . ((string) $time ?: '00:00')))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    /** ID destinasi RajaOngkir untuk kota asal (gudang). */
    public static function originId(): ?int
    {
        $fixed = config('rajaongkir.origin_id');

        if ($fixed) {
            return (int) $fixed;
        }

        $zone = self::resolveZone(ShippingService::originCity());

        return isset($zone['id']) ? (int) $zone['id'] : null;
    }

    /** Label tujuan yang rapi, mis. "Coblong, Kota Bandung, Jawa Barat". */
    public static function destinationLabel(array $item): string
    {
        return self::destinationChoice($item)['label'];
    }

    /** Preserve village and postcode: multiple destinations may share a district. */
    public static function destinationChoice(array $item): array
    {
        $village = self::title($item['subdistrict_name'] ?? $item['village_name'] ?? '');
        $district = self::title($item['district_name'] ?? '');
        $city = self::title($item['city_name'] ?? '');
        $province = self::title($item['province_name'] ?? '');
        $zip = trim((string) ($item['zip_code'] ?? ''));
        $zip = preg_match('/^\d{5}$/', $zip) ? $zip : '';
        $raw = trim((string) ($item['label'] ?? ''));
        $parts = array_filter([$village, $district, $city, $province]);
        // Some API versions put village information only in the full label.
        $label = $village === '' && $raw !== '' ? self::title($raw) : implode(', ', $parts);
        if ($label === '') {
            $label = self::title($raw);
        }
        if ($zip === '' && preg_match('/\b(\d{5})\b/', $label, $match)) {
            $zip = $match[1];
        }
        if ($zip !== '' && !str_contains($label, $zip)) {
            $label .= ', ' . $zip;
        }

        return ['id' => (int) ($item['id'] ?? 0), 'label' => $label,
            'village' => $village, 'district' => $district, 'city' => $city,
            'province' => $province, 'postal_code' => $zip];
    }

    /** Only return locations that actually match the search, best matches first. */
    public static function checkoutDestinations(string $query): array
    {
        $normalize = fn ($value) => trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', Str::lower((string) $value)));
        $query = $normalize($query);
        $tokens = array_values(array_filter(explode(' ', $query), fn ($t) => $t !== ''));
        if (!$tokens) {
            return [];
        }
        $rows = self::searchDestinations($query, 50);
        if (count($tokens) > 1) {
            $rows = array_merge($rows, self::searchDestinations($tokens[0], 50));
        }
        $matches = [];
        foreach ($rows as $row) {
            $item = self::destinationChoice($row);
            $haystack = $normalize($item['label'] . ' ' . $item['district'] . ' ' . $item['city'] . ' ' . $item['province']);
            if (!$item['id'] || !$item['label'] || !collect($tokens)->every(fn ($t) => str_contains($haystack, $t))) {
                continue;
            }
            $score = 0;
            foreach (['postal_code' => 100, 'district' => 90, 'city' => 80, 'village' => 70, 'province' => 60] as $field => $weight) {
                $value = $normalize($item[$field]);
                if ($value === $query || ($field === 'city' && self::normalizeCity($item[$field]) === $query)) {
                    $score = max($score, $weight);
                } elseif ($value !== '' && str_starts_with($value, $query)) {
                    $score = max($score, $weight - 20);
                }
            }
            $matches[] = $item + ['score' => $score];
        }
        usort($matches, fn ($a, $b) => ($b['score'] <=> $a['score']) ?: strcasecmp($a['label'], $b['label']));
        return collect($matches)->unique('id')->unique(fn ($i) => $normalize($i['label']))
            ->take(30)->map(function ($i) { unset($i['score']); return $i; })->values()->all();
    }

    /**
     * Tarif ongkir per kurir dari RajaOngkir untuk satu tujuan dan berat (gram).
     * Mengembalikan null bila semua permintaan gagal, agar pemanggil bisa memakai tarif tetap.
     *
     * @return array<int, array{code: string, service: string, description: string, cost: int, etd: string}>|null
     */
    public static function costs(int $origin, int $destination, int $weight): ?array
    {
        if (!self::configured()) {
            return null;
        }

        $weight = max(1, $weight);
        $rows = [];
        $ok = 0;

        foreach (array_values(array_unique(config('rajaongkir.couriers', []))) as $code) {
            $key = 'rajaongkir:cost:' . md5($origin . '|' . $destination . '|' . $weight . '|' . $code);

            if (Cache::has($key)) {
                $rows = array_merge($rows, Cache::get($key, []));
                $ok++;

                continue;
            }

            try {
                $res = self::client()->asForm()->post('/calculate/domestic-cost', [
                    'origin' => $origin,
                    'destination' => $destination,
                    'weight' => $weight,
                    'courier' => $code,
                    'price' => 'lowest',
                ]);

                if (!$res->successful()) {
                    logger()->warning('RajaOngkir: hitung ongkir gagal', ['status' => $res->status(), 'courier' => $code]);

                    continue;
                }

                $items = [];

                foreach ((array) $res->json('data', []) as $i) {
                    if (!is_array($i)) {
                        continue;
                    }

                    $items[] = [
                        'code' => Str::lower((string) ($i['code'] ?? $code)),
                        'service' => (string) ($i['service'] ?? ''),
                        'description' => (string) ($i['description'] ?? ''),
                        'cost' => (int) ($i['cost'] ?? 0),
                        'etd' => (string) ($i['etd'] ?? ''),
                    ];
                }

                Cache::put($key, $items, now()->addHour());
                $rows = array_merge($rows, $items);
                $ok++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $ok > 0 ? $rows : null;
    }
}
