<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = ['id'];

    public const STATUS_LABELS = [
        'Pending' => 'Menunggu pembayaran',
        'Paid' => 'Dibayar',
        'Packed' => 'Dikemas',
        'Shipped' => 'Dikirim',
        'Completed' => 'Selesai',
        'Cancelled' => 'Dibatalkan',
    ];

    public const PAYMENT_LABELS = [
        'Unpaid' => 'Belum dibayar',
        'Paid' => 'Lunas',
        'Failed' => 'Gagal / kedaluwarsa',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'snap_token_at' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function events()
    {
        return $this->hasMany(ShipmentEvent::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function getRouteKeyName()
    {
        return 'order_code';
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_LABELS[$this->payment_status] ?? $this->payment_status;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'Paid';
    }

    /** Pesanan masih boleh dibayar lewat Midtrans. */
    public function canPay(): bool
    {
        return $this->status === 'Pending' && $this->payment_status !== 'Paid';
    }
}
