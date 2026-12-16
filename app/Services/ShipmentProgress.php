<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ShipmentEvent;
use Carbon\Carbon;
use Illuminate\Support\Str;

/** Progress follows confirmed order/event status; payment is not delivery. */
class ShipmentProgress
{
    public const STAGES = ['Pesanan dikemas', 'Dikirim', 'Dalam perjalanan', 'Sedang diantar', 'Diterima'];

    public static function summary(Order $order): array
    {
        $events = $order->events;
        $stage = max((int) ($events->map(fn (ShipmentEvent $e) => self::stageOf($e))->max() ?? 0), match ($order->status) {
            'Completed' => 5, 'Shipped' => 2, 'Packed' => 1, default => 0,
        });
        if (in_array($order->status, ['Pending', 'Paid', 'Cancelled'], true)) {
            $stage = 0;
        }
        if ($order->status === 'Completed') {
            $stage = 5;
        }
        $latest = $stage > 0 ? ($events->first(fn ($e) => self::stageOf($e) === $stage)) : $events->first();
        $title = $order->status === 'Cancelled' ? 'Pesanan dibatalkan' : ($latest?->title ?? ($stage ? self::STAGES[$stage - 1] : $order->statusLabel()));

        return [
            'stage' => $stage,
            'stages' => array_map(fn (int $i, string $label) => [
                'label' => $label, 'done' => $i + 1 <= $stage, 'current' => $i + 1 === $stage,
            ], array_keys(self::STAGES), self::STAGES),
            'title' => $title,
            'description' => $order->status === 'Cancelled' ? null : ($latest?->description ?: ($latest?->location ? 'Lokasi: ' . $latest->location : null)),
            'location' => $latest?->location,
            'updated_at' => $latest?->occurred_at ?? $order->updated_at,
            'eta' => self::estimate($order, $stage, $latest),
            'final' => in_array($order->status, ['Completed', 'Cancelled'], true),
            'cancelled' => $order->status === 'Cancelled',
        ];
    }

    /** Normalize quoted ETD without duplicating day/hour units. */
    public static function normalizeEta(?string $raw): string
    {
        $text = trim((string) $raw);
        if ($text === '') return '';
        $text = preg_replace('/\b(?:business|working)\s+days?\b/i', 'hari kerja', $text);
        $text = preg_replace('/\bdays?\b/i', 'hari', $text);
        $text = preg_replace('/\bhours?\b/i', 'jam', $text);
        $text = preg_replace('/\bhari\s+hari\b/i', 'hari', $text);
        $text = preg_replace('/\bjam\s+hari\b/i', 'jam', $text);
        $text = preg_replace('/\bhari kerja\s+hari\b/i', 'hari kerja', $text);
        if (preg_match('/^\d+\s*(?:[-–]\s*\d+)?$/u', $text)) $text .= ' hari';
        return trim($text);
    }

    private static function estimate(Order $order, int $stage, ?ShipmentEvent $latest): string
    {
        if ($order->status === 'Cancelled') return 'Pengiriman dibatalkan';
        if ($stage === 5) {
            $at = $order->delivered_at ?? $latest?->occurred_at;
            return $at ? 'Diterima pada ' . $at->translatedFormat('d M Y, H:i') . ' WIB' : 'Paket sudah diterima';
        }
        $eta = self::normalizeEta($order->eta);
        if ($stage < 2) {
            if (!$order->isPaid()) return 'Menunggu pembayaran';
            return $eta !== '' ? $eta . ' setelah paket dikirim' : 'Menunggu paket dikirim';
        }
        if ($stage === 4 && $latest?->occurred_at) {
            return $latest->occurred_at->isToday() ? 'Diperkirakan tiba hari ini' : 'Sedang diantar · menunggu pembaruan kurir';
        }
        if (!$order->shipped_at || !preg_match('/^(\d+)\s*(?:[-–]\s*(\d+))?\s*(hari kerja|hari|jam)$/iu', $eta, $m)) {
            return $eta !== '' ? $eta . ' sejak dikirim' : 'Menunggu estimasi dari kurir';
        }
        $start = Carbon::parse($order->shipped_at);
        $unit = Str::lower($m[3]);
        $add = fn ($n) => match ($unit) {
            'jam' => $start->copy()->addHours($n),
            'hari kerja' => $start->copy()->addWeekdays($n),
            default => $start->copy()->addDays($n),
        };
        $min = $add((int) $m[1]);
        $max = $add(max((int) $m[1], (int) ($m[2] ?: $m[1])));
        if (($unit === 'jam' ? $max : $max->copy()->endOfDay())->isPast()) return 'Melewati perkiraan awal · menunggu pembaruan kurir';
        if ($unit === 'jam') {
            return $min->equalTo($max) ? $max->translatedFormat('d M, H:i') . ' WIB' : $min->translatedFormat('d M, H:i') . ' – ' . $max->translatedFormat('d M, H:i') . ' WIB';
        }
        $min = $min->isPast() ? now() : $min;
        return $min->isSameDay($max) ? $max->translatedFormat('d M Y') : $min->translatedFormat('d M') . ' – ' . $max->translatedFormat('d M Y');
    }

    public static function stageOf(ShipmentEvent $e): int
    {
        return match ($e->code) {
            'created', 'paid', 'cancelled', 'payment_failed' => 0,
            'packed' => 1,
            'pickup', 'shipped' => 2,
            'hub_origin', 'transit', 'hub_dest' => 3,
            'out_for_delivery' => 4,
            'delivered' => 5,
            default => Str::startsWith((string) $e->code, 'rjo-') ? self::classify((string) $e->title) : 0,
        };
    }

    private static function classify(string $title): int
    {
        $t = Str::lower($title);
        if (Str::contains($t, ['pembayaran', 'payment', 'dibatalkan', 'pesanan dibuat', 'gagal', 'failed', 'belum diterima', 'not delivered', 'undelivered', 'return'])) return 0;
        if (Str::contains($t, ['out for delivery', 'sedang diantar', 'dalam pengantaran'])) return 4;
        if (Str::contains($t, ['hub', 'sort', 'transit', 'gudang', 'warehouse', 'perjalanan', 'arrived', 'received at', 'diterima di'])) return 3;
        if (Str::contains($t, ['delivered', 'paket diterima', 'diterima oleh', 'diterima pembeli', 'diterima penerima', 'diterima pelanggan', 'pengiriman selesai'])) return 5;
        if (Str::contains($t, ['diambil', 'dikirim', 'pickup', 'picked'])) return 2;
        if (Str::contains($t, ['dikemas'])) return 1;
        return 0;
    }
}
