
@extends('layouts.store')

@section('title', 'Pesanan Saya — CODICIA')
@section('robots', 'noindex,nofollow')

@section('content')
<main class="wrap section">

    <h1>Pesanan Saya</h1>

    @forelse($orders as $order)
        <article class="panel order-card">

            <div class="order-card-header">
                <div>
                    <span class="muted">Nomor Pesanan</span>
                    <h3>{{ $order->order_code }}</h3>
                </div>

                <span class="status">{{ $order->statusLabel() }}</span>
            </div>

            <div class="order-card-info">

                <p>
                    Tanggal:
                    {{ $order->created_at->format('d/m/Y H:i') }}
                </p>

                <p>
                    Metode Pembayaran:
                    {{ $order->payment_method }}
                </p>

                <p>
                    Status Pembayaran:
                    {{ $order->paymentLabel() }}
                </p>

                @if($order->tracking_number)
                    <p>Resi: <b>{{ $order->tracking_number }}</b> ({{ $order->courier }})</p>
                @endif

                <h3>
                    Total:
                    Rp{{ number_format($order->total, 0, ',', '.') }}
                </h3>

            </div>

            <a href="{{ route('orders.show', $order) }}"
                class="btn yellow">
                {{ $order->canPay() ? 'Bayar / Lihat Pesanan' : 'Detail & Lacak Paket' }}
            </a>

        </article>
    @empty

        <div class="panel">
            <h3>Belum Ada Pesanan</h3>
            <p class="muted">
                Kamu belum memiliki riwayat pesanan.
            </p>

            <a href="{{ route('shop') }}" class="btn yellow">
                Mulai Belanja
            </a>
        </div>

    @endforelse

    <div class="pagination">
        {{ $orders->links() }}
    </div>

</main>
@endsection
