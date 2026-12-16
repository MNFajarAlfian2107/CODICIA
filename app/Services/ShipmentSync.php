<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Pembaruan paket otomatis.
 * - Resi simulasi (SIM...): langkah berjalan sesuai waktu sejak dikirim (config/shipping.php).
 * - Resi kurir asli: riwayat diambil dari RajaOngkir dan disimpan sebagai event baru.
 * Dijalankan oleh perintah terjadwal (codicia:sync-shipments) dan saat halaman lacak dibuka.
 */
class ShipmentSync
{
    /** Sinkronkan satu pesanan, paling sering sekali per 5 menit. */
    public static function touch(Order $order): Order
    {
        if (Cache::add('ship-sync:' . $order->id, 1, now()->addMinutes(5))) {
            try {
                self::sync($order);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $order->fresh() ?? $order;
    }

    public static function sync(Order $order): void
    {
        if ($order->status !== 'Shipped' || !$order->tracking_number) {
            return;
        }

        if (self::isSimulated($order->tracking_number)) {
            self::simulate($order);
        } else {
            self::fromCourier($order);
        }
    }

    private static function simulate(Order $order): void
    {
        if (!config('shipping.simulation.enabled')) {
            return;
        }

        $start = Carbon::parse($order->shipped_at ?? $order->updated_at ?? now());
        $done = $order->events()->pluck('code')->all();

        foreach (config('shipping.simulation.minutes') as $code => $minutes) {
            if (in_array($code, $done, true)) {
                continue;
            }

            $at = $start->copy()->addMinutes($minutes);

            if ($at->isFuture()) {
                break;
            }

            [$title, $desc] = config('shipping.steps')[$code];
            ShippingService::event($order, $code, $title, $desc, self::simulatedLocation($order, $code), $at);

            if ($code === 'delivered') {
                $order->forceFill(['status' => 'Completed', 'delivered_at' => $at])->save();

                return;
            }
        }
    }

    private static function simulatedLocation(Order $order, string $code): ?string
    {
        $origin = ShippingService::originCity();

        return match ($code) {
            'pickup' => $origin,
            'hub_origin' => 'Hub ' . $origin,
            'hub_dest' => 'Hub ' . $order->city,
            'out_for_delivery', 'delivered' => $order->city,
            default => null,
        };
    }

    private static function fromCourier(Order $order): void
    {
        $code = $order->courier_code ? config('rajaongkir.couriers.' . $order->courier_code) : null;

        if (!$code || !RajaOngkirService::configured()) {
            return;
        }

        $data = RajaOngkirService::trackWaybill($order->tracking_number, $code);

        if (!$data) {
            return;
        }

        $known = $order->events()->pluck('code')->all();

        // Dari yang paling lama, agar urutan waktu tetap benar.
        foreach (array_reverse($data['events']) as $e) {
            $key = 'rjo-' . substr(md5($e['title'] . '|' . $e['city'] . '|' . ($e['at'] ?? '')), 0, 16);

            if (in_array($key, $known, true)) {
                continue;
            }

            ShippingService::event(
                $order,
                $key,
                $e['title'],
                null,
                $e['city'] !== '' ? $e['city'] : null,
                $e['at'] ? Carbon::parse($e['at']) : now()
            );
        }

        if ($data['delivered']) {
            $order->forceFill(['status' => 'Completed', 'delivered_at' => now()])->save();
        }
    }

    private static function isSimulated(string $resi): bool
    {
        return \Illuminate\Support\Str::startsWith($resi, config('rajaongkir.simulated_prefixes', []));
    }
}
