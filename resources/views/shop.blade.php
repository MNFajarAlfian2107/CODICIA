@extends('layouts.store')
@section('title', 'Katalog Streetwear — CODICIA')
@section('description', 'Jelajahi koleksi kaos, hoodie, celana, sweater, dan aksesoris streetwear CODICIA.')
@section('content')
    <main class="wrap section">
        <h1 class="sr-only">Katalog produk</h1>
        <div class="shop-layout">

            {{-- Sidebar Kategori --}}
            <aside class="panel filters">
                <h3>Kategori</h3>

                <a
                    class="{{ !request('category') ? 'selected' : '' }}"
                    href="{{ route('shop', request()->except(['category', 'page'])) }}"
                >
                    Semua produk
                </a>

                @foreach (\App\Models\Product::CATEGORIES as $key => $name)
                    <a
                        class="{{ request('category') === $key ? 'selected' : '' }}"
                        href="{{ route('shop', array_merge(request()->except('page'), ['category' => $key])) }}"
                    >
                        {{ $name }}
                    </a>
                @endforeach
            </aside>

            {{-- Daftar Produk --}}
            <div>

                {{-- Pengurutan Produk --}}
                <form class="sort" action="{{ route('shop') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">
                    <input type="hidden" name="category" value="{{ request('category') }}">

                    <label for="sort">Urutkan</label>

                    <select id="sort" name="sort" data-autosubmit>
                        <option value="">Rekomendasi</option>

                        @foreach ([
                            'new' => 'Terbaru',
                            'price_asc' => 'Harga terendah',
                            'price_desc' => 'Harga tertinggi',
                        ] as $key => $label)
                            <option
                                value="{{ $key }}"
                                @selected(request('sort') === $key)
                            >
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <noscript>
                        <button type="submit">Urutkan</button>
                    </noscript>
                </form>

                {{-- Produk --}}
                <div class="products shop-products">
                    @forelse ($products as $p)
                        @include('partials.product-card', ['p' => $p, 'eager' => $loop->index < 4])

                    @empty
                        <div class="empty">
                            Belum ada produk yang sesuai.

                            <a href="{{ route('shop') }}">
                                Lihat semua
                            </a>
                        </div>
                    @endforelse
                </div>

                {{-- Pagination --}}
                {{ $products->links('partials.pagination') }}

            </div>
        </div>
    </main>
@endsection