
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffd600">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Codicia© — Official Store')</title>
    <meta name="description" content="@yield('description', 'CODICIA adalah toko streetwear Indonesia: kaos, hoodie, celana, sweater, dan aksesoris dengan pembayaran aman dan pengiriman yang bisa dilacak.')">
    <meta name="robots" content="@yield('robots', 'index,follow')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="CODICIA">
    <meta property="og:title" content="@yield('title', 'Codicia© — Official Store')">
    <meta property="og:description" content="@yield('description', 'Streetwear Indonesia dengan pembayaran aman dan pengiriman yang bisa dilacak.')">
    <meta property="og:image" content="@yield('og_image', asset('assets/img/hero-banner-1200.webp'))">

    <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/css/store.min.css') }}?v={{ @filemtime(public_path('assets/css/store.min.css')) }}">
    @stack('head')

    <script defer src="{{ asset('assets/js/store.js') }}?v={{ @filemtime(public_path('assets/js/store.js')) }}"></script>
</head>

<body>

    <header class="header">
        <div class="wrap head-row">

            <a class="brand" href="{{ route('home') }}">
                codicia©
            </a>

            <form class="search" action="{{ route('shop') }}">
                <input
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari kaos, hoodie, dan lainnya"
                    aria-label="Cari produk"
                >

                <button aria-label="Cari">
                    @include('partials.icon', ['icon' => 'search'])
                </button>
            </form>

            <nav class="head-actions" aria-label="Menu utama">

                {{-- Keranjang --}}
                <a class="icon-link" href="{{ route('cart') }}" aria-label="Keranjang">
                    @include('partials.icon', ['icon' => 'bag'])
                    <span class="count" data-cart-count>
                        {{ array_sum(array_column(session('cart', []), 'qty')) }}
                    </span>
                </a>

                {{-- Wishlist untuk semua pengunjung --}}
                <a class="icon-link" href="{{ route('wishlist') }}" aria-label="Wishlist">
                    @include('partials.icon', ['icon' => 'heart'])

                    <span class="count" data-wishlist-count>
                        {{ count(\App\Support\Wishlist::ids()) }}
                    </span>
                </a>

                {{-- Menu akun --}}
                <details class="account-menu">
                    <summary class="icon-link account-trigger" aria-label="Akun">
                        @include('partials.icon', ['icon' => 'user'])

                        @auth
                            <span class="account-flag">🏴</span>
                        @endauth
                    </summary>

                    <div class="dropdown right">
                        @auth
                            <a href="{{ route('account') }}">Profil saya</a>
                            <a href="{{ route('orders') }}">Pesanan saya</a>

                            @if (auth()->user()->role === 'admin')
                                <a href="{{ route('admin.index') }}">Dashboard admin</a>
                            @endif

                            <form action="{{ route('logout') }}" method="post">
                                @csrf
                                <button type="submit">Keluar</button>
                            </form>
                        @else
                            <button type="button" class="auth-open-btn" data-auth-open="login">
                                Masuk
                            </button>

                            <button type="button" class="auth-open-btn" data-auth-open="register">
                                Daftar
                            </button>
                        @endauth
                    </div>
                </details>

            </nav>
        </div>
    </header>

    {{-- Notifikasi global --}}
    @include('partials.flash')
    <div id="store-toast" class="store-toast" hidden>
        <span class="toast-symbol" aria-hidden="true">✓</span>
        <div class="toast-copy"><b data-toast-title></b><p data-toast-message role="status" aria-live="polite"></p></div>
        <a class="toast-link" href="{{ route('cart') }}" data-toast-link data-wishlist-url="{{ route('wishlist') }}">Lihat keranjang</a>
        <button class="toast-close" type="button" aria-label="Tutup notifikasi">×</button>
    </div>

    @yield('content')

    <footer class="footer">
        <div class="wrap footer-grid">

            <div>
                <a class="brand" href="{{ route('home') }}">
                    codicia©
                </a>
                <p></p>
            </div>

            <div>
                <b>Belanja</b>
                <a href="{{ route('shop') }}">Semua koleksi</a>
                <a href="{{ route('cart') }}">Keranjang</a>
            </div>

            <div>
                <b>Akun</b>
                <a href="{{ route('orders') }}">Pesanan saya</a>
                <a href="{{ route('account') }}">Pengaturan akun</a>
            </div>

            <div>
                <b>CODICIA</b>
                <a href="{{ route('about') }}">Tentang kami</a>
                <span>Indonesia</span>
            </div>

        </div>

        <div class="wrap footer-bottom">
            @ {{ date('Y') }} CODICIA. Made In Indonesia.
        </div>
    </footer>

    @include('partials.help')

    {{-- Popup login dan daftar --}}
    
{{-- POPUP LOGIN, REGISTER, DAN RESET PASSWORD --}}
    <div class="auth-modal" id="authModal" role="dialog" aria-modal="true" aria-label="Masuk atau daftar" data-auto-open="{{ session('auth_panel') }}">
        <div class="auth-overlay" data-auth-close></div>

        <div class="auth-popup">
            <button type="button" class="auth-close" data-auth-close aria-label="Tutup">&times;</button>

            <div class="auth-tabs">
                <button type="button" data-auth-tab="login" class="active">Masuk</button>
                <button type="button" data-auth-tab="register">Daftar</button>
            </div>

            @if(session('status'))
                <p class="auth-message">{{ session('status') }}</p>
            @endif

            @if($errors->any())
                <p class="auth-error">{{ $errors->first() }}</p>
            @endif

            {{-- LOGIN --}}
            <div class="auth-content" id="authLogin">
                <h2>Halo, Selamat Datang!</h2>

                <p class="auth-sub">
                    Belum punya akun?
                    <a href="#" data-auth-tab="register">Daftar sekarang</a>
                </p>

                <form method="POST" action="{{ route('login.submit') }}" class="form-stack">
                    @csrf

                    <label>Email atau nomor HP
                        <input type="text" name="identity"
                            placeholder="Masukkan email atau nomor HP" value="{{ old('identity') }}"
                            autocomplete="username" required>
                    </label>

                    <label>Kata sandi
                        <input type="password" name="password"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password" required>
                    </label>

                    <label class="check">
                        <input type="checkbox" name="remember" value="1">
                        Ingat saya
                    </label>

                    <button class="btn yellow full" type="submit">Masuk</button>
                </form>

                <p class="auth-forgot">
                    <a href="#" data-auth-tab="forgot">Lupa kata sandi?</a>
                </p>

                <div class="auth-divider">atau</div>

                <a href="{{ route('social.redirect', ['provider' => 'google']) }}"
                class="auth-google">
                    <svg viewBox="0 0 48 48" width="19" height="19" aria-hidden="true"><path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.7-.4-4H24v7.7h11a9.4 9.4 0 0 1-4.1 6.2v5h6.6c3.9-3.6 6.1-8.8 6.1-14.9z"/><path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.6-5a12.3 12.3 0 0 1-18.3-6.4H5.8v5.2A20 20 0 0 0 24 44z"/><path fill="#FBBC05" d="M12.6 27.7a12 12 0 0 1 0-7.4v-5.2H5.8a20 20 0 0 0 0 17.8z"/><path fill="#EA4335" d="M24 11.9c3 0 5.8 1 7.9 3.1l5.9-5.9A19.2 19.2 0 0 0 24 4 20 20 0 0 0 5.8 15.1l6.8 5.2A12 12 0 0 1 24 11.9z"/></svg>
                    Masuk dengan Google
                </a>
            </div>

            {{-- REGISTER --}}
            <div class="auth-content" id="authRegister" hidden>
                <h2>Buat Akun Baru</h2>

                <p class="auth-sub">
                    Sudah punya akun?
                    <a href="#" data-auth-tab="login">Masuk sekarang</a>
                </p>

                <form method="POST" action="{{ route('register') }}" class="form-stack">
                    @csrf

                    <label>Nama lengkap
                        <input name="name" value="{{ old('name') }}" placeholder="Nama lengkap"
                            autocomplete="name" required>
                    </label>

                    <label>Email
                        <input type="email" name="email" value="{{ old('email') }}"
                            placeholder="nama@email.com"
                            autocomplete="email" required>
                    </label>

                    <label>Nomor HP (opsional)
                        <input type="tel" name="phone"
                            placeholder="081234567890" autocomplete="tel">
                    </label>

                    <label>Kata sandi
                        <input type="password" name="password"
                            minlength="8" maxlength="72"
                            placeholder="Minimal 8 karakter"
                            autocomplete="new-password" required>
                    </label>

                    <label>Konfirmasi kata sandi
                        <input type="password" name="password_confirmation"
                            placeholder="Ulangi kata sandi"
                            autocomplete="new-password" required>
                    </label>

                    <button class="btn yellow full" type="submit">
                        Daftar sekarang
                    </button>
                </form>

                <div class="auth-divider">atau daftar dengan</div>

                <a href="{{ route('social.redirect', ['provider' => 'google']) }}"
                class="auth-google">
                    <svg viewBox="0 0 48 48" width="19" height="19" aria-hidden="true"><path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.7-.4-4H24v7.7h11a9.4 9.4 0 0 1-4.1 6.2v5h6.6c3.9-3.6 6.1-8.8 6.1-14.9z"/><path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.6-5a12.3 12.3 0 0 1-18.3-6.4H5.8v5.2A20 20 0 0 0 24 44z"/><path fill="#FBBC05" d="M12.6 27.7a12 12 0 0 1 0-7.4v-5.2H5.8a20 20 0 0 0 0 17.8z"/><path fill="#EA4335" d="M24 11.9c3 0 5.8 1 7.9 3.1l5.9-5.9A19.2 19.2 0 0 0 24 4 20 20 0 0 0 5.8 15.1l6.8 5.2A12 12 0 0 1 24 11.9z"/></svg>
                    Daftar dengan Google
                </a>
            </div>

            {{-- LUPA PASSWORD --}}
            <div class="auth-content" id="authForgot" hidden>
                <h2>Lupa Kata Sandi?</h2>
                <p class="auth-sub">
                    Masukkan email yang terhubung dengan akun CODICIA.
                </p>

                <form method="POST" action="{{ route('password.otp.send') }}"
                    class="form-stack">
                    @csrf

                    <label>Email
                        <input type="email" name="email"
                            placeholder="nama@email.com"
                            autocomplete="email" required>
                    </label>

                    <button class="btn yellow full" type="submit">
                        Kirim kode OTP
                    </button>
                </form>

                <p class="auth-forgot">
                    <a href="#" data-auth-tab="login">Kembali ke login</a>
                </p>
            </div>

            {{-- VERIFIKASI OTP --}}
            <div class="auth-content" id="authOtp" hidden>
                <h2>Verifikasi Email</h2>
                <p class="auth-sub">
                    Masukkan email dan kode OTP 6 digit yang dikirimkan ke email kamu.
                </p>

                <form method="POST" action="{{ route('password.otp.verify') }}"
                    class="form-stack">
                    @csrf

                    <label>Email
                        <input type="email" name="email" value="{{ session('otp_email', old('email')) }}"
                            placeholder="nama@email.com" autocomplete="email" required>
                    </label>

                    <label>Kode OTP
                        <input type="text" name="otp"
                            placeholder="Masukkan 6 digit OTP"
                            inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code"
                            maxlength="6" required>
                    </label>

                    <button class="btn yellow full" type="submit">
                        Verifikasi OTP
                    </button>
                </form>

                <p class="auth-forgot">
                    <a href="#" data-auth-tab="forgot">Kirim kode baru</a>
                </p>
            </div>

            {{-- PASSWORD BARU --}}
            <div class="auth-content" id="authReset" hidden>
                <h2>Buat Kata Sandi Baru</h2>
                <p class="auth-sub">
                    Masukkan kata sandi baru untuk akun CODICIA kamu.
                </p>

                <form method="POST" action="{{ route('password.otp.reset') }}"
                    class="form-stack">
                    @csrf

                    <label>Kata sandi baru
                        <input type="password" name="password"
                            minlength="8" maxlength="72"
                            placeholder="Minimal 8 karakter" required>
                    </label>

                    <label>Konfirmasi kata sandi
                        <input type="password" name="password_confirmation"
                            minlength="8" maxlength="72"
                            placeholder="Ulangi kata sandi" required>
                    </label>

                    <button class="btn yellow full" type="submit">
                        Simpan kata sandi baru
                    </button>
                </form>
            </div>
        </div>
    </div>


</body>
</html>