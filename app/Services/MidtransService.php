<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Integrasi Midtrans Snap lewat REST API (tanpa paket tambahan).
 * Dokumentasi: https://docs.midtrans.com
 */
class MidtransService
{
    public function serverKey(): ?string
    {
        return config('services.midtrans.server_key') ?: null;
    }

    public function clientKey(): ?string
    {
        return config('services.midtrans.client_key') ?: null;
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production');
    }

    public function configured(): bool
    {
        return $this->serverKey() && $this->clientKey();
    }

    public function snapJsUrl(): string
    {
        return ($this->isProduction() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com') . '/snap/snap.js';
    }

    private function snapBase(): string
    {
        return $this->isProduction() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    public function signatureKey(): ?string
    {
        return config('services.midtrans.signature_key') ?: null;
    }

    private function apiBase(): string
    {
        return $this->isProduction() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    /** Buat (atau pakai ulang) token Snap untuk pesanan. */
    public function createSnap(Order $order): array
    {
        if (!$this->configured()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi. Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di .env.');
        }

        // Token masih berlaku (24 jam) dan belum ada hasil akhir -> pakai ulang.
        if (
            $order->snap_token && $order->midtrans_order_id && $order->payment_status === 'Unpaid'
            && $order->snap_token_at && $order->snap_token_at->gt(now()->subHours(23))
        ) {
            return ['token' => $order->snap_token, 'redirect_url' => $order->snap_redirect_url];
        }

        $order->loadMissing('items');

        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                'id' => 'P' . $item->product_id . '-' . Str::limit($item->size, 10, ''),
                'price' => (int) $item->price,
                'quantity' => (int) $item->qty,
                'name' => Str::limit($item->product_name . ' (' . $item->size . ')', 50, ''),
            ];
        }
        $items[] = [
            'id' => 'SHIPPING',
            'price' => (int) $order->shipping_cost,
            'quantity' => 1,
            'name' => Str::limit('Ongkir ' . $order->courier, 50, ''),
        ];
        if ($order->discount > 0) {
            $items[] = [
                'id' => 'DISCOUNT',
                'price' => -1 * (int) $order->discount,
                'quantity' => 1,
                'name' => Str::limit('Voucher ' . $order->voucher_code, 50, ''),
            ];
        }

        $gross = array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $items));
        if ($gross !== (int) $order->total) {
            throw new RuntimeException('Total pesanan tidak sesuai dengan rincian item.');
        }

        $attempt = $order->payment_attempts + 1;
        $midtransId = $order->order_code . '-' . $attempt;

        $address = [
            'first_name' => Str::limit($order->customer_name, 50, ''),
            'phone' => $order->phone,
            'address' => Str::limit($order->address, 200, ''),
            'city' => $order->city,
            'postal_code' => $order->postal_code,
            'country_code' => 'IDN',
        ];

        $payload = [
            'transaction_details' => [
                'order_id' => $midtransId,
                'gross_amount' => $gross
            ],

            'enabled_payments' => [
                'gopay',
                'shopeepay',
                'other_qris',
                'bca_va',
                'bni_va',
                'bri_va',
                'permata_va',
                'echannel',
            ],

            'item_details' => $items,

            'customer_details' => [
                'first_name' => Str::limit($order->customer_name, 50, ''),
                'email' => $order->email,
                'phone' => $order->phone,
                'billing_address' => $address,
                'shipping_address' => $address,
            ],

            'expiry' => [
                'unit' => 'hours',
                'duration' => 24
            ],

            'callbacks' => [
                'finish' => route('orders.show', $order)
            ],
        ];

        $res = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()->asJson()->timeout(20)
            ->post($this->snapBase() . '/snap/v1/transactions', $payload);

        if (!$res->successful() || !$res->json('token')) {
            Log::error('Midtrans Snap gagal', ['status' => $res->status(), 'body' => $res->body()]);
            throw new RuntimeException('Gagal membuat transaksi pembayaran. Periksa key Midtrans lalu coba lagi.');
        }

        $order->update([
            'midtrans_order_id' => $midtransId,
            'payment_attempts' => $attempt,
            'snap_token' => $res->json('token'),
            'snap_redirect_url' => $res->json('redirect_url'),
            'snap_token_at' => now(),
            'payment_method' => 'Midtrans',
        ]);

        return ['token' => $res->json('token'), 'redirect_url' => $res->json('redirect_url')];
    }

    /** Ambil status transaksi langsung dari Midtrans (server ke server). */
    public function fetchStatus(string $midtransOrderId): ?array
    {
        if (!$this->serverKey()) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diatur.');
        }

        try {
            $res = Http::withBasicAuth($this->serverKey(), '')
                ->acceptJson()
                ->timeout(15)
                ->get($this->apiBase() . '/v2/' . rawurlencode($midtransOrderId) . '/status');
        } catch (\Throwable $e) {
            Log::error('Midtrans status request gagal terhubung', [
                'order_id' => $midtransOrderId,
                'error' => $e->getMessage(),
            ]);
            throw new RuntimeException('Tidak dapat terhubung ke server Midtrans. Coba lagi beberapa saat.');
        }

        if ((string) $res->json('status_code') === '404') {
            Log::warning('Midtrans tidak menemukan transaksi saat cek status', [
                'order_id' => $midtransOrderId,
                'response' => $res->json(),
            ]);
            return null;
        }

        if (!$res->successful()) {
            Log::error('Midtrans menolak permintaan cek status', [
                'order_id' => $midtransOrderId,
                'http_status' => $res->status(),
                'response' => $res->json() ?: $res->body(),
            ]);
            throw new RuntimeException('Midtrans menolak permintaan cek status. Periksa Server Key dan mode Sandbox/Production.');
        }

        $payload = $res->json();
        if (!is_array($payload) || empty($payload['order_id'])) {
            Log::error('Respons cek status Midtrans tidak valid', [
                'order_id' => $midtransOrderId,
                'response' => $payload,
            ]);
            throw new RuntimeException('Respons status dari Midtrans tidak valid.');
        }

        if (!hash_equals($midtransOrderId, (string) $payload['order_id'])) {
            Log::critical('Order ID respons Midtrans tidak cocok', [
                'requested_order_id' => $midtransOrderId,
                'returned_order_id' => $payload['order_id'],
            ]);
            throw new RuntimeException('ID transaksi dari Midtrans tidak cocok dengan pesanan.');
        }

        return $payload;
    }

    /** Signature notifikasi: sha512(order_id + status_code + gross_amount + server_key). */
    public function validSignature(array $p): bool
    {
        $secret = $this->signatureKey();

        if (
            !$secret ||
            empty($p['signature_key']) ||
            !isset($p['order_id'], $p['status_code'], $p['gross_amount'])
        ) {
            return false;
        }

        $expected = hash(
            'sha512',
            $p['order_id'] .
            $p['status_code'] .
            $p['gross_amount'] .
            $secret
        );

        return hash_equals($expected, $p['signature_key']);
    }

    /** Sinkronkan pesanan dengan status terbaru di Midtrans. */
    public function sync(Order $order): Order
    {
        if (!$order->midtrans_order_id) {
            return $order;
        }

        $status = $this->fetchStatus($order->midtrans_order_id);

        if (!$status) {
            return $order;
        }

        if (!$this->validSignature($status)) {
            Log::critical('Signature respons cek status Midtrans tidak valid', [
                'order_id' => $order->midtrans_order_id,
            ]);

            throw new RuntimeException(
                'Verifikasi respons pembayaran Midtrans gagal.'
            );
        }

        $this->apply($status);

        return $order->fresh();
    }

    public static function methodLabel(array $p): string
    {
        $type = $p['payment_type'] ?? '';

        return match ($type) {
            'bank_transfer' => isset($p['va_numbers'][0]['bank'])
                ? strtoupper($p['va_numbers'][0]['bank']) . ' Virtual Account'
                : (isset($p['permata_va_number']) ? 'Permata Virtual Account' : 'Transfer Bank'),
            'echannel' => 'Mandiri Bill Payment',
            'gopay' => 'GoPay',
            'qris' => 'QRIS',
            'shopeepay' => 'ShopeePay',
            'credit_card' => 'Kartu Kredit/Debit',
            'cstore' => 'Gerai Retail (' . ($p['store'] ?? '-') . ')',
            'akulaku' => 'Akulaku',
            'kredivo' => 'Kredivo',
            '' => 'Midtrans',
            default => Str::headline($type),
        };
    }

    /**
     * Terapkan hasil transaksi (dari notifikasi atau cek status) ke pesanan.
     * Payload HARUS sudah diverifikasi signature-nya oleh pemanggil.
     */
    public function apply(array $p): ?Order
    {
        $midtransId = (string) ($p['order_id'] ?? '');
        $code = preg_replace('/-\d+$/', '', $midtransId);

        return DB::transaction(function () use ($p, $midtransId, $code) {
            $order = Order::where('order_code', $code)->lockForUpdate()->first();
            if (!$order) {
                return null;
            }

            $gross = (int) round((float) ($p['gross_amount'] ?? 0));
            if ($gross !== (int) $order->total) {
                Log::warning('Midtrans: nominal tidak cocok', ['order' => $order->order_code, 'gross' => $gross]);
                return null;
            }

            $status = $p['transaction_status'] ?? '';
            $fraud = $p['fraud_status'] ?? 'accept';
            $isCurrent = $order->midtrans_order_id === $midtransId;
            $method = self::methodLabel($p);

            $paid = $status === 'settlement' || ($status === 'capture' && $fraud === 'accept');

            if ($paid) {
                if ($order->payment_status !== 'Paid') {
                    $order->payment_status = 'Paid';
                    $order->paid_at = now();
                    $order->payment_type = $p['payment_type'] ?? null;
                    $order->payment_method = $method;

                    if ($order->status === 'Pending') {
                        $order->status = 'Paid';
                    } elseif ($order->status === 'Cancelled') {
                        Log::warning('Midtrans: pesanan dibatalkan tetapi dibayar, perlu refund manual', ['order' => $order->order_code]);
                    }
                    $order->save();

                    ShippingService::event($order, 'paid', 'Pembayaran diterima',
                        'Pembayaran via ' . $method . ' berhasil. Pesanan akan segera diproses.');
                }
                return $order;
            }

            // Hasil non-lunas hanya berlaku untuk percobaan pembayaran yang sedang aktif.
            if (!$isCurrent || $order->payment_status === 'Paid') {
                return $order;
            }

            if ($status === 'pending' || ($status === 'capture' && $fraud === 'challenge')) {
                $order->payment_type = $p['payment_type'] ?? $order->payment_type;
                $order->payment_method = $method;
                $order->save();
            } elseif (in_array($status, ['expire', 'cancel'], true)) {
                OrderService::cancel($order->id, 'Pembayaran ' . ($status === 'expire' ? 'kedaluwarsa' : 'dibatalkan') . '.', true);
            } elseif (in_array($status, ['deny', 'failure'], true)) {
                $order->payment_status = 'Failed';
                $order->save();
            }

            return $order->fresh();
        });
    }
}

