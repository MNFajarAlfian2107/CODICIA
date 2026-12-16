<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Batalkan pesanan, kembalikan stok dan kuota voucher.
     * Aman dipanggil berulang (idempoten).
     */
    public static function cancel(int $orderId, string $note, bool $markPaymentFailed = false): ?Order
    {
        return DB::transaction(function () use ($orderId, $note, $markPaymentFailed) {
            $o = Order::whereKey($orderId)->lockForUpdate()->first();

            if (!$o || $o->status === 'Cancelled') {
                return $o;
            }

            foreach ($o->items()->get() as $item) {
                Product::whereKey($item->product_id)->increment('stock', $item->qty);
            }

            if ($o->voucher_code) {
                Voucher::where('code', $o->voucher_code)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            $o->status = 'Cancelled';
            if ($markPaymentFailed && $o->payment_status === 'Unpaid') {
                $o->payment_status = 'Failed';
            }
            $o->save();

            ShippingService::event($o, 'cancelled', 'Pesanan dibatalkan', $note);

            return $o;
        });
    }
}
