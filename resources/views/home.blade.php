@extends('layouts.store')
@push('head')
<link rel="preload" as="image" type="image/webp" href="{{ asset('assets/img/hero-banner-1200.webp') }}"
    imagesrcset="{{ asset('assets/img/hero-banner-400.webp') }} 400w, {{ asset('assets/img/hero-banner-800.webp') }} 800w, {{ asset('assets/img/hero-banner-1200.webp') }} 1200w, {{ asset('assets/img/hero-banner-1600.webp') }} 1600w"
    imagesizes="(max-width: 760px) 100vw, 50vw" fetchpriority="high">
@endpush
@section('content')
<div class="benefits" role="region" aria-label="Info & Promo CODICIA">
    <div class="benefit-marquee">
        <div class="benefit-track">
        @for($i = 0; $i < 4; $i++)
        <div class="benefit-row" @if($i > 0) aria-hidden="true" @endif>
            <span class="benefit-item">@include('partials.icon',['icon'=>'shield']) <span>Checkout aman</span></span>
            <i class="benefit-sep" aria-hidden="true"></i>
            <span class="benefit-item">@include('partials.icon',['icon'=>'box']) <span>Koleksi streetwear lokal</span></span>
            <i class="benefit-sep" aria-hidden="true"></i>
            <a href="{{ route('shop') }}" class="benefit-item benefit-voucher" @if($i > 0) tabindex="-1" @endif>
            <span class="benefit-badge">BIG DISCOUNT</span>
            <span class="benefit-badge">HARGA MURAH</span>
            </a>
            <i class="benefit-sep" aria-hidden="true"></i>
        </div>
        @endfor
        </div>
    </div>
</div>
<main class="wrap main-home"><section class="hero"><div class="hero-copy"><h1>KOLEKSI TERBARU</h1> <p>Temukan streetwear yang cocok dengan gayamu. Dari kaos grafis hingga hoodie dan aksesoris.</p><a class="btn dark" href="{{ route('shop') }}">Belanja sekarang @include('partials.icon',['icon'=>'arrow'])</a><div class="hero-note">CODICIA · CULTURE STREETWEAR</div></div><div class="hero-image"><img src="{{ asset('assets/img/hero-banner-1200.webp') }}" srcset="{{ asset('assets/img/hero-banner-400.webp') }} 400w, {{ asset('assets/img/hero-banner-800.webp') }} 800w, {{ asset('assets/img/hero-banner-1200.webp') }} 1200w, {{ asset('assets/img/hero-banner-1600.webp') }} 1600w" sizes="(max-width: 760px) 100vw, 50vw" width="1600" height="900" fetchpriority="high" decoding="async" alt="Koleksi streetwear CODICIA"></div></section>
<section class="promo-grid"><a class="promo promo-yellow" href="{{ route('products.show', 'noir-cargo') }}"><div><span>TOP PRODUCT</span><h2>Noir Cargo</h2><b>Lihat koleksi →</b></div><img src="{{ asset('assets/img/noir-cargo-real-400.webp') }}" width="400" height="533" loading="lazy" decoding="async" alt="Noir Cargo"></a><a class="promo promo-dark" href="{{ route('products.show', 'mono-code-tee') }}"><div><span>NEW PRODUCT</span><h2>Mono Code</h2><b>Lihat koleksi →</b></div><img src="{{ asset('assets/img/mono-code-400.webp') }}" width="400" height="416" loading="lazy" decoding="async" alt="Mono Code"></a></section>
<section class="section"><div class="section-head"><div><h2>Rekomendasi untuk kamu</h2></div><a href="{{ route('shop') }}">Lihat semua →</a></div><div class="products">@foreach($products as $p) @include('partials.product-card',['p'=>$p]) @endforeach</div></section></main>@endsection