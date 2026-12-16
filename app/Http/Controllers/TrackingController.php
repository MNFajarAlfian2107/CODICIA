<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\GeocodeService;
use App\Services\RajaOngkirService;
use App\Services\ShipmentProgress;
use App\Services\ShipmentSync;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TrackingController
{
    /**
     * Halaman publik: lacak paket dengan nomor resi.
     * Tidak menampilkan data pribadi pembeli (nama, telepon, alamat lengkap).
     */
    public function index(Request $r)
    {
        $resi = strtoupper((string) preg_replace('/\s+/', '', (string) $r->query('resi', '')));
        $kurir = (string) $r->query('kurir', '');
        $kurirOptions = config('rajaongkir.tracking_couriers', []);

        if (!array_key_exists($kurir, $kurirOptions)) {
            $kurir = '';
        }

        $order = null;
        $invalid = false;
        $zones = null;
        $map = null;
        $progress = null;
        $simulated = false;
        $courier = null;       // resi dari kurir yang bukan pesanan toko
        $courierError = null;

        if ($resi !== '') {
            if (!preg_match('/^[A-Z0-9]{6,30}$/', $resi)) {
                $invalid = true;
            } else {
                $order = Order::where('tracking_number', $resi)->first();

                if ($order) {
                    // Riwayat diperbarui otomatis sebelum ditampilkan.
                    $order = ShipmentSync::touch($order)->load('events');
                    $zones = $this->zones($order);
                    $map = $this->map($zones);
                    $progress = ShipmentProgress::summary($order);
                    $simulated = Str::startsWith($resi, config('rajaongkir.simulated_prefixes', []));
                } elseif ($kurir !== '') {
                    [$courier, $courierError] = $this->courierData($resi, $kurir);
                }
            }
        }

        return view('tracking.index', compact(
            'resi', 'kurir', 'kurirOptions', 'order', 'invalid', 'zones', 'map',
            'progress', 'simulated', 'courier', 'courierError'
        ));
    }

    /** Zona asal dan tujuan. Memakai data resmi RajaOngkir bila tersedia. */
    private function zones($order): array
    {
        $origin = RajaOngkirService::resolveZone(ShippingService::originCity());
        $destination = RajaOngkirService::resolveZone((string) $order->city, $order->postal_code);
        if ($order->destination_label && $order->destination_id) {
            // A postcode can cover several villages. Keep the buyer's selected destination.
            $selected = $destination && (string) $destination['id'] === (string) $order->destination_id;
            $destination = [
                'label' => $order->destination_label,
                'geo' => $order->destination_label,
                'verified' => $selected,
            ];
        }

        return [
            'origin' => $origin ?? [
                'label' => ShippingService::originCity(),
                'geo' => ShippingService::originCity(),
                'verified' => false,
            ],
            'destination' => $destination ?? [
                'label' => trim($order->city . ' ' . $order->postal_code),
                'geo' => (string) $order->city,
                'verified' => false,
            ],
        ];
    }

    /** Koordinat asal dan tujuan untuk peta. Null bila keduanya tidak bisa ditemukan. */
    private function map(array $zones): ?array
    {
        $from = GeocodeService::locate($zones['origin']['geo']);
        $to = GeocodeService::locate($zones['destination']['geo']);

        if (!$from && !$to) {
            return null;
        }

        return [
            'from' => $from ? ['name' => $zones['origin']['label'], 'lat' => $from['lat'], 'lng' => $from['lng']] : null,
            'to' => $to ? ['name' => $zones['destination']['label'], 'lat' => $to['lat'], 'lng' => $to['lng']] : null,
        ];
    }

    /** @return array{0: ?array, 1: ?string} */
    private function courierData(string $resi, string $kurirCode): array
    {
        if (!RajaOngkirService::configured()) {
            return [null, 'Pelacakan kurir belum diaktifkan di server.'];
        }

        $data = RajaOngkirService::trackWaybill($resi, $kurirCode);

        return $data
            ? [$data, null]
            : [null, 'Resi tidak ditemukan di kurir yang dipilih.'];
    }
}
