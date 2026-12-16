@extends('layouts.store')

@section('title', 'Pesanan '.$order->order_code.' — CODICIA')
@section('robots','noindex,nofollow')

@section('content')

<main class="wrap section">

    <h1>{{ $order->order_code }}</h1>

    @php($payable = $order->canPay())

    @if($payable)

        <section class="panel pay-box"
                data-pay
                data-pay-url="{{ route('orders.pay', $order) }}"
                data-status-url="{{ route('orders.payment-status', $order) }}"
                data-order-url="{{ route('orders.show', $order) }}"
                data-autopay="{{ $autoPay && $midtrans->configured() ? '1' : '0' }}">

            <div>
                <h2>Selesaikan pembayaran</h2>

                <p class="muted">
                    Total
                    <b>Rp{{ number_format($order->total,0,',','.') }}</b>.
                    Pembayaran diproses aman oleh Midtrans.
                </p>

                @unless($midtrans->configured())
                    <p class="alert error">
                        Midtrans belum dikonfigurasi di server
                        (MIDTRANS_SERVER_KEY / MIDTRANS_CLIENT_KEY).
                    </p>
                @endunless

                <p class="muted" data-pay-msg role="status" aria-live="polite"></p>
            </div>

            <div class="pay-actions">

                <button type="button"
                        class="btn yellow"
                        data-pay-btn
                        @disabled(!$midtrans->configured())>
                    Bayar sekarang
                </button>

                <button type="button"
                        class="btn outline"
                        data-check-btn>
                    Periksa status
                </button>

            </div>

        </section>

        @if($midtrans->configured())
            <script src="{{ $midtrans->snapJsUrl() }}"
                    data-client-key="{{ $midtrans->clientKey() }}"
                    defer></script>
        @endif

    @endif

    <div class="checkout-grid">

        <div>

            <div class="panel">

                <h2>
                    Detail pesanan
                    <span class="status">{{ $order->statusLabel() }}</span>
                </h2>

                @foreach($order->items as $item)

                    <div class="order-row">

                        <div>
                            <b>{{ $item->product_name }}</b>
                            <small>{{ $item->size }} · {{ $item->qty }} pcs</small>
                        </div>

                        <b>
                            Rp{{ number_format($item->price*$item->qty,0,',','.') }}
                        </b>

                    </div>

                @endforeach

                <h3>Pengiriman</h3>

                <p>{{ $order->customer_name }} · {{ $order->phone }}</p>

                <p>
                    {{ $order->address }},
                    {{ $order->city }}
                    {{ $order->postal_code }}
                </p>

                <p>
                    Kurir: <b>{{ $order->courier }}</b>
                </p>

                <p>
                    Nomor resi:
                    <b>
                        {{ $order->tracking_number ?: 'Belum tersedia (dibuat saat paket dikirim)' }}
                    </b>
                </p>

            </div>

            <section class="panel" style="margin-top:18px" aria-labelledby="lacak">

                <h2 id="lacak">Lacak paket</h2>

                @include('tracking.progress', ['progress' => $progress])

                <h3 style="margin-top:20px">Riwayat pengiriman</h3>
                @include('partials.tracking-timeline', [
                    'events' => $order->events
                ])

                @if(!$progress['final'] && $order->isPaid())
                    <script>setTimeout(function () { if (!document.hidden) location.reload(); else window.addEventListener('focus', () => location.reload(), {once:true}); }, 30000);</script>
                @endif

            </section>

        </div>

        <aside class="panel summary">

            <h2>Pembayaran</h2>

            <div>
                <span>Metode</span>
                <b>{{ $order->payment_method }}</b>
            </div>

            <div>
                <span>Status</span>
                <b>{{ $order->paymentLabel() }}</b>
            </div>

            @if($order->paid_at)

                <div>
                    <span>Dibayar</span>
                    <b>{{ $order->paid_at->format('d/m/Y H:i') }}</b>
                </div>

            @endif

            <div>
                <span>Subtotal</span>
                <b>
                    Rp{{ number_format($order->subtotal,0,',','.') }}
                </b>
            </div>

            <div>
                <span>Ongkir</span>
                <b>
                    Rp{{ number_format($order->shipping_cost,0,',','.') }}
                </b>
            </div>

            <hr>

            <div>
                <b>Total</b>
                <b>
                    Rp{{ number_format($order->total,0,',','.') }}
                </b>
            </div>

            @if($order->tracking_number)

                <a class="btn outline full"
                href="{{ route('track', ['resi' => $order->tracking_number]) }}">
                    Buka halaman lacak
                </a>

            @endif

        </aside>

    </div>

</main>

@endsection