<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\ShipmentSync;
use Illuminate\Console\Command;

class SyncShipments extends Command
{
    protected $signature = 'codicia:sync-shipments';

    protected $description = 'Perbarui riwayat paket yang sedang dikirim (simulasi dan kurir asli).';

    public function handle(): int
    {
        $checked = 0;

        Order::where('status', 'Shipped')
            ->whereNotNull('tracking_number')
            ->orderBy('id')
            ->chunkById(100, function ($orders) use (&$checked) {
                foreach ($orders as $order) {
                    try {
                        ShipmentSync::sync($order);
                        $checked++;
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }
            });

        $this->info("Sinkronisasi selesai: {$checked} pesanan diperiksa.");

        return self::SUCCESS;
    }
}
