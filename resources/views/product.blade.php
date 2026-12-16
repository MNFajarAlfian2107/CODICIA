
@extends('layouts.store')

@section('title', $product->name.' — CODICIA')
@section('description', \Illuminate\Support\Str::limit(trim(strip_tags($product->description)) ?: $product->name.' di CODICIA Official Store.', 155))
@section('og_image', $product->imageData()['src'])
@push('head')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name,
    'image' => $product->imageData()['src'], 'description' => $product->description,
    'offers' => ['@type' => 'Offer', 'priceCurrency' => 'IDR', 'price' => $product->price,
        'availability' => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => route('products.show', $product)],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<main class="wrap section">

    {{-- DETAIL PRODUK --}}
    <div class="detail-grid">

        <div class="detail-photo">
            @include('partials.product-img', ['p' => $product, 'eager' => true, 'sizes' => '(max-width: 900px) 100vw, 50vw'])
        </div>

        <div class="detail-info">
            <span class="kicker">{{ $product->category }}</span>

            <h1>{{ $product->name }}</h1>

            <div class="rating">
                @if($reviews->count())
                    ★ {{ number_format($reviews->avg('rating'), 1) }}
                    · {{ $reviews->count() }} ulasan
                @else
                    Belum ada ulasan
                @endif
            </div>

            <div class="detail-price">
                Rp{{ number_format($product->price, 0, ',', '.') }}

                @if($product->old_price)
                    <del>
                        Rp{{ number_format($product->old_price, 0, ',', '.') }}
                    </del>
                @endif
            </div>

            <p>{{ $product->description }}</p>

            {{-- KERANJANG --}}
            @if($product->stock > 0)
                <form class="form-stack" data-add-to-cart
                    action="{{ route('cart.add', $product) }}"
                    method="POST">
                    @csrf

                    <span class="label-text" id="size-label">Pilih ukuran</span>

                    <div class="sizes" role="radiogroup" aria-labelledby="size-label">
                        @foreach($product->sizeOptions() as $size)
                            <label>
                                <input
                                    type="radio"
                                    name="size"
                                    value="{{ $size }}"
                                    @checked($loop->first)
                                >
                                <span>{{ $size }}</span>
                            </label>
                        @endforeach
                    </div>

                    <label>
                        Jumlah

                        <div class="quantity">
                            <button type="button" data-minus aria-label="Kurangi jumlah">−</button>

                            <input
                                type="number"
                                name="qty"
                                aria-label="Jumlah"
                                value="1"
                                min="1"
                                max="{{ min(99, $product->stock) }}"
                                required
                            >

                            <button type="button" data-plus aria-label="Tambah jumlah">+</button>
                        </div>
                    </label>

                    <span class="muted">
                        Stok: {{ $product->stock }} pcs
                    </span>

                    <button type="submit" class="btn yellow full" data-cart-submit>
                        @include('partials.icon', ['icon' => 'bag'])
                        Masukkan keranjang
                    </button>
                    <a class="continue-shopping" href="{{ route('shop') }}">← Lanjut belanja</a>
                </form>
            @else
                <div class="alert error">Stok habis</div>
            @endif

            {{-- WISHLIST --}}
            <form method="POST"
                action="{{ route('wishlist.toggle', $product) }}"
                data-wishlist-form>
                @csrf

                <button class="btn outline full">
                    @include('partials.icon', ['icon' => 'heart'])
                    Simpan ke wishlist
                </button>
            </form>

            <div class="detail-note">
                @include('partials.icon', ['icon' => 'shield'])
                Checkout dengan validasi stok dan harga
            </div>
        </div>
    </div>

    {{-- ULASAN PRODUK --}}
    <section class="section" id="ulasan">
        <h2>Ulasan pelanggan</h2>

        @forelse($reviews as $review)
            <article class="panel review">
                <b>{{ $review->user->name }}</b>

                <span>★ {{ $review->rating }}/5</span>

                <p>{{ $review->comment }}</p>
            </article>
        @empty
        @endforelse

        
        @auth
            @php
                $myReview = \App\Models\Review::where(
                    'product_id',
                    $product->id
                )->where(
                    'user_id',
                    auth()->id()
                )->first();
            @endphp

            <div class="panel review-form">
                <form method="POST"
                    class="form-stack"
                    action="{{ route('review', $product) }}">
                    @csrf

                    <h3>
                        {{ $myReview ? 'Edit ulasan' : 'Tulis ulasan produk' }}
                    </h3>

                    @if($errors->any())
                        <div class="alert error">
                            @foreach($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <label>
                        Rating
                        <select name="rating" required>
                            @for($i = 5; $i >= 1; $i--)
                                <option
                                    value="{{ $i }}"
                                    @selected(old('rating', $myReview->rating ?? 5) == $i)
                                >
                                    {{ $i }}⭐
                                </option>
                            @endfor
                        </select>
                    </label>

                    <label>
                        Ulasan
                        <textarea name="comment" maxlength="1000" required>{{ old('comment', $myReview->comment ?? '') }}</textarea>
                    </label>

                    <button type="submit" class="btn yellow">
                        {{ $myReview ? 'Perbarui ulasan' : 'Kirim ulasan' }}
                    </button>
                </form>
            </div>
        @endauth


        @guest
            <p class="muted">
                Silakan masuk untuk memberikan ulasan.
            </p>
        @endguest
    </section>

    {{-- PRODUK TERKAIT --}}
    <section class="section">
        <h2>Produk terkait</h2>

        <div class="products">
            @foreach($related as $p)
                @include('partials.product-card', ['p' => $p])
            @endforeach
        </div>
    </section>

</main>
@endsection