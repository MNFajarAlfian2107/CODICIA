<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpireOrders extends Command
{
    protected $signature = 'codicia:expire-orders {--hours=25}';

    protected $description = 'Batalkan pesanan yang belum dibayar melewati batas waktu (stok dikembalikan)';

    public function handle(MidtransService $midtrans): int
    {
        $n = 0;

        Order::where('status', 'Pending')
            ->where('payment_status', '!=', 'Paid')
            ->where('created_at', '<', now()->subHours((int) $this->option('hours')))
            ->each(function (Order $o) use ($midtrans, &$n) {
                // Cek dulu ke Midtrans; bisa jadi sudah dibayar tetapi notifikasi belum masuk.
                $o = $midtrans->sync($o);
                if ($o->status === 'Pending' && $o->payment_status !== 'Paid') {
                    OrderService::cancel($o->id, 'Pesanan dibatalkan otomatis karena batas waktu pembayaran habis.', true);
                    $n++;
                }
            });

        $this->info("{$n} pesanan dibatalkan.");

        return self::SUCCESS;
    }
}
