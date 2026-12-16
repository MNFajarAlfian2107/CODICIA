<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class PaymentController
{
    public function __construct(private MidtransService $midtrans)
    {
    }

    /** Buat token Snap untuk membuka popup pembayaran Midtrans. */
    public function pay(Request $r, Order $order)
    {
        abort_unless($order->user_id === $r->user()->id, 403);

        if ($order->isPaid()) {
            return $this->respond($r, ['paid' => true, 'message' => 'Pembayaran sudah lunas.']);
        }

        if (!$order->canPay()) {
            return $this->respond($r, ['message' => 'Pesanan ini tidak dapat dibayar.'], 422);
        }

        try {
            $snap = $this->midtrans->createSnap($order);
        } catch (\Throwable $e) {
            report($e);

            return $this->respond($r, ['message' => $e->getMessage()], 503);
        }

        if (!$r->expectsJson()) {
            return redirect()->away($snap['redirect_url']);
        }

        return response()->json(['token' => $snap['token']]);
    }

    /** Cek status ke Midtrans (server ke server) lalu perbarui pesanan. */
    public function status(Request $r, Order $order)
    {
        abort_unless($order->user_id === $r->user()->id, 403);

        try {
            $order = $this->midtrans->sync($order);
        } catch (\Throwable $e) {
            report($e);

            return $this->respond($r, [
                'message' => 'Status belum dapat diperiksa dari Midtrans. Periksa koneksi database, Server Key, dan mode Sandbox, lalu coba lagi.',
            ], 502);
        }

        return $this->respond($r, [
            'payment_status' => $order->payment_status,
            'status' => $order->status,
            'paid' => $order->isPaid(),
            'message' => $order->isPaid()
                ? 'Pembayaran berhasil dikonfirmasi.'
                : 'Midtrans belum mengonfirmasi pembayaran. Jika baru membayar, tunggu sebentar lalu periksa lagi.',
        ]);
    }

    private function respond(Request $r, array $data, int $code = 200)
    {
        if ($r->expectsJson()) {
            return response()->json($data, $code);
        }

        return back()->with($code < 300 ? 'success' : 'error', $data['message'] ?? 'Status pembayaran diperbarui.');
    }
}
