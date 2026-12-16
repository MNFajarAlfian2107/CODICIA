<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ShipmentEvent;
use Illuminate\Support\Str;
use RuntimeException;

class ShippingService
{
    public static function couriers(): array
    {
        return config('shipping.couriers', []);
    }

    public static function courier(?string $code): array
    {
        $all = self::couriers();

        return $all[$code]
            ?? $all[config('shipping.default')]
            ?? reset($all);
    }

    public static function originCity(): string
    {
        return config('shipping.origin_city', 'Surabaya');
    }

    public static function generateResi(?string $courierCode): string
    {
        $courier = self::courier($courierCode);

        for ($i = 0; $i < 25; $i++) {
            $number = '';

            for ($d = 0; $d < $courier['digits']; $d++) {
                $number .= random_int(0, 9);
            }

            $resi = $courier['prefix'] . now()->format('ymd') . $number;

            if (!Order::where('tracking_number', $resi)->exists()) {
                return $resi;
            }
        }

        throw new RuntimeException('Gagal membuat nomor resi.');
    }

    public static function ensureResi(Order $order): string
    {
        if (!$order->tracking_number) {
            $order->tracking_number = self::generateResi($order->courier_code);
            $order->save();
        }

        return $order->tracking_number;
    }

    public static function event(
        Order $order,
        string $code,
        string $title,
        ?string $description = null,
        ?string $location = null,
        ?\DateTimeInterface $at = null
    ): ShipmentEvent {
        return $order->events()->create([
            'code' => $code,
            'title' => $title,
            'description' => $description,
            'location' => $location,
            'occurred_at' => $at ?? now(),
        ]);
    }

    /**
     * Pilihan kurir beserta ongkirnya untuk tujuan dan berat (gram) tertentu.
     * Memakai tarif RajaOngkir bila API aktif dan tujuan diketahui; selain itu memakai tarif tetap.
     *
     * @return array{source: string, options: array<int, array{key: string, name: string, service: string, cost: int, eta: string, source: string}>}
     */
    public static function options(?int $destinationId, int $weight): array
    {
        if ($destinationId && RajaOngkirService::configured()) {
            $origin = RajaOngkirService::originId();
            $rows = $origin ? RajaOngkirService::costs($origin, $destinationId, $weight) : null;

            if ($rows !== null) {
                $options = [];

                foreach (self::couriers() as $key => $courier) {
                    $code = config('rajaongkir.couriers.' . $key);
                    $wantedService = Str::upper((string) config('rajaongkir.services.' . $key));

                    $matches = collect($rows)->where('code', $code)->sortBy('cost')->values();

                    if ($matches->isEmpty()) {
                        continue; // kurir ini tidak melayani tujuan tersebut
                    }

                    $pick = $matches->first(fn ($r) => Str::upper($r['service']) === $wantedService) ?? $matches->first();

                    $options[] = [
                        'key' => $key,
                        'name' => $courier['name'],
                        'service' => $pick['service'],
                        'cost' => (int) $pick['cost'],
                        'eta' => ShipmentProgress::normalizeEta($pick['etd']) ?: $courier['eta'],
                        'source' => 'rajaongkir',
                    ];
                }

                return ['source' => 'rajaongkir', 'options' => $options];
            }
        }

        // Tarif tetap: API belum diisi, tujuan belum dipilih, atau API sedang gagal.
        $options = [];

        foreach (self::couriers() as $key => $courier) {
            $options[] = [
                'key' => $key,
                'name' => $courier['name'],
                'service' => '',
                'cost' => (int) $courier['cost'],
                'eta' => $courier['eta'],
                'source' => 'flat',
            ];
        }

        return ['source' => 'flat', 'options' => $options];
    }
}
