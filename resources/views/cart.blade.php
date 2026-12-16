@extends('layouts.store')

@section('title', 'Keranjang — CODICIA')
@section('robots', 'noindex,follow')

@section('content')

<main class="wrap section">

    <h1>Keranjang belanja</h1>

    @if($rows->isEmpty())

        <div class="panel empty">
            <h2>Keranjang masih kosong</h2>
            <p>Temukan koleksi yang kamu suka.</p>
            <a class="btn yellow" href="{{ route('shop') }}">
                Mulai belanja
            </a>
        </div>

    @else

        <div class="checkout-grid">

            <div class="panel">

                @foreach($rows as $row)

                    <div class="cart-row">

                        @include('partials.product-img', [
                            'p' => $row['product'],
                            'sizes' => '88px'
                        ])

                        <div class="cart-info">

                            <a href="{{ route('products.show', $row['product']) }}">
                                <b>{{ $row['product']->name }}</b>
                            </a>

                            <small class="muted">
                                Ukuran {{ $row['size'] }}
                            </small>

                            <strong>
                                Rp{{ number_format($row['total'], 0, ',', '.') }}
                            </strong>

                        </div>

                        <div class="cart-controls">

                            <form
                                method="POST"
                                action="{{ route('cart.update', $row['key']) }}"
                                class="cart-qty-form"
                            >
                                @csrf
                                @method('PATCH')

                                <div class="qty-control">

                                    <button
                                        type="button"
                                        class="qty-btn qty-minus"
                                        aria-label="Kurangi jumlah"
                                    >
                                        −
                                    </button>

                                    <input
                                        type="number"
                                        name="qty"
                                        aria-label="Jumlah"
                                        min="1"
                                        max="99"
                                        value="{{ $row['qty'] }}"
                                        readonly
                                    >

                                    <button
                                        type="button"
                                        class="qty-btn qty-plus"
                                        aria-label="Tambah jumlah"
                                    >
                                        +
                                    </button>

                                </div>

                            </form>

                            <form
                                method="POST"
                                action="{{ route('cart.remove', $row['key']) }}"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="text-button">
                                    Hapus
                                </button>
                            </form>

                        </div>

                    </div>

                @endforeach

            </div>

            <aside class="panel summary">

                <h2>Ringkasan belanja</h2>

                <div>
                    <span>Subtotal</span>

                    <b>
                        Rp{{ number_format($rows->sum('total'), 0, ',', '.') }}
                    </b>
                </div>

                <p class="muted">
                    Ongkos kirim dihitung saat checkout berdasarkan kurir yang dipilih.
                </p>

                <a class="btn yellow full" href="{{ route('checkout') }}">
                    Lanjut checkout
                </a>

            </aside>

        </div>

    @endif

</main>

@endsection
