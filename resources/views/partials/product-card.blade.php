
@php($isWishlisted = in_array($p->id, \App\Support\Wishlist::ids(), true))

<article class="product-card">

    <div class="product-photo">

        <a href="{{ route('products.show', $p) }}">
            @include('partials.product-img', ['p' => $p, 'eager' => $eager ?? false])
        </a>

        @if($p->old_price && $p->old_price > $p->price)
            <span class="discount">
                -{{ round(100 * ($p->old_price - $p->price) / $p->old_price) }}%
            </span>
        @elseif($p->badge)
            <span class="product-badge">{{ $p->badge }}</span>
        @endif

        {{-- Tombol Wishlist --}}
        <form action="{{ route('wishlist.toggle', $p) }}" method="post" class="wish-form" data-wishlist-form>
            @csrf

            <button
                type="submit"
                class="{{ $isWishlisted ? 'is-active' : '' }}"
                aria-label="{{ $isWishlisted ? 'Hapus dari wishlist' : 'Tambahkan ke wishlist' }}"
                aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}"
            >
                @include('partials.icon', ['icon' => 'heart'])
            </button>
        </form>

    </div>

    <a class="product-info" href="{{ route('products.show', $p) }}">

        <span class="muted tiny">
            {{ \App\Models\Product::CATEGORIES[$p->category] ?? $p->category }}
        </span>

        <h3>{{ $p->name }}</h3>

        <strong>
            Rp{{ number_format($p->price, 0, ',', '.') }}
        </strong>

        @if($p->old_price && $p->old_price > $p->price)
            <del>
                Rp{{ number_format($p->old_price, 0, ',', '.') }}
            </del>
        @endif

        <small class="stock">
            {{ $p->stock > 0 ? 'Stok tersedia' : 'Stok habis' }}
        </small>

    </a>

</article>