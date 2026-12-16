@extends('layouts.store')
@section('title', 'Tentang Kami — CODICIA')
@section('content')

<main class="wrap section">
    <section class="about-editorial">
        <p>
            <strong>CODICIA</strong> adalah brand streetwear kalcer asal Indonesia yang menghadirkan koleksi pakaian dan aksesoris berkarakter.
        </p>
    </section>

    {{-- METODE PEMBAYARAN --}}
    <section class="payment-section">
        <div class="payment-heading">
            <span class="payment-eyebrow">SECURE PAYMENT</span>
            <h2>Metode Pembayaran</h2>
        </div>

        <div class="payment-category">
            <h3>QRIS & E-Wallet</h3>
            <div class="payment-logos">
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/qris.png') }}" alt="QRIS">
                </div>
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/gopay.png') }}" alt="GoPay">
                </div>
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/shopeepay.png') }}" alt="ShopeePay">
                </div>
            </div>
        </div>

        <div class="payment-category">
            <h3>Virtual Account & Transfer Bank</h3>
            <div class="payment-logos">
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/bca.png') }}" alt="BCA">
                </div>
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/bni.png') }}" alt="BNI">
                </div>
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/bri.png') }}" alt="BRI">
                </div>
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/mandiri.png') }}" alt="Mandiri">
                </div>
            </div>
        </div>

        <div class="payment-category">
            <h3>Kartu & Pembayaran Retail</h3>
            <div class="payment-logos">
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/visa.png') }}" alt="Visa">
                </div>
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/indomaret.png') }}" alt="Indomaret">
                </div>
                <div class="payment-logo">
                    <img src="{{ asset('assets/img/payment/alfamart.png') }}" alt="Alfamart">
                </div>
            </div>
        </div>

        <div class="payment-footer">
            <span class="payment-check"> </span>
            <strong>Powered by Midtrans</strong>
        </div>
    </section>
</main>
@endsection