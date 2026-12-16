# CODICIA — Laravel Streetwear Store

Migrasi dari `codicia-store-login.zip` (PHP native) ke Laravel 12. Katalog awal berisi 16 produk dan lima kategori dari SQL sumber. UI terinspirasi struktur marketplace Toco, memakai identitas CODICIA dan aset produk asli. Tidak memakai logo atau aset Toco.

## Jalankan di Windows / XAMPP

Persyaratan: PHP 8.2+ (8.3/8.4 disarankan), Composer 2, MySQL/MariaDB, ekstensi PHP standar Laravel termasuk `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `curl`, `zip`. Aktifkan MySQL di XAMPP. Apache tidak wajib untuk `artisan serve`.

1. Ekstrak ZIP, buka folder `CODICIA-Laravel` melalui VS Code.
2. Buat database kosong **codicia_store_laravel** di phpMyAdmin (database berbeda dari database lama). Jangan gunakan `migrate:fresh` pada database berisi data penting.
3. Buka terminal PowerShell di folder proyek. Jalankan:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan codicia:optimize-images
php artisan serve
```

Jika `.env` sudah ada, jangan timpa; sesuaikan kredensial database. Jika XAMPP memakai port selain 3306, ubah `DB_PORT`. Jika `php` tidak ditemukan, tambahkan direktori `php` XAMPP ke PATH terminal, misalnya `$env:Path = 'C:\xampp\php;' + $env:Path` (sesuaikan lokasi instalasi). Composer diperlukan dan harus dipasang terlebih dahulu.

Buka http://127.0.0.1:8000. Tidak perlu npm/Vite karena CSS dan JavaScript sudah ada di `public/assets`.

**Penting untuk foto produk:** foto hasil upload berada di `storage/app/public/products`. Jalankan `php artisan storage:link` satu kali setelah mengekstrak proyek agar folder `public/storage` terhubung ke lokasi foto. Jika foto kategori Kaos masih kosong, pastikan file upload ada di `storage/app/public/products` dan jalankan ulang perintah tersebut dari folder proyek. Model produk sudah diarahkan untuk membentuk URL foto melalui disk `public` Laravel.

## Admin

Buka terminal kedua, jalankan `php artisan codicia:admin`, isi nama/email/password unik, lalu login di `/login`. Admin akan diarahkan ke `/admin`. Tidak ada password admin bawaan.

## Halaman

Beranda `/`, katalog `/shop`, produk `/products/{slug}`, login `/login`, register `/register`, keranjang `/cart`, checkout `/checkout`, pesanan `/orders`, wishlist `/wishlist`, profil `/account`, tentang `/about`, admin `/admin`, kelola produk `/admin/products`, kelola pesanan `/admin/orders`.

## Fitur baru

### 1. Login / daftar dengan Google
Isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` di `.env`, lalu `php artisan config:clear`.
Di Google Cloud Console (APIs & Services > Credentials > OAuth client ID, tipe *Web application*) daftarkan
**Authorized redirect URI** yang sama persis dengan `GOOGLE_REDIRECT_URI` (mis. `http://127.0.0.1:8000/auth/google/callback`).
Buka situs dengan host yang sama (jangan campur `localhost` dan `127.0.0.1`).
Jika email Google sudah terdaftar secara lokal, akun ditautkan otomatis (email Google sudah terverifikasi).
Pengguna baru lewat Google langsung dibuatkan akun. **Jangan menaruh key langsung di `config/services.php`**; selalu lewat `.env`.

### 2. Lupa kata sandi dengan OTP email
Alur: Lupa kata sandi > masukkan email > OTP 6 digit (berlaku 5 menit, maksimal 5 kali salah, sekali pakai) > sandi baru.
Isi `MAIL_*` di `.env` (Gmail memakai *App password*, lihat `.env.example`). Untuk uji tanpa email asli pakai `MAIL_MAILER=log`;
OTP tercatat di `storage/logs/laravel.log`. Tabel `password_reset_otps` kini dibuat oleh migrasi baru.

### 3. Pembayaran Midtrans (Snap)
Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY` (mode Sandbox) di `.env`. Alur: checkout membuat pesanan, halaman pesanan membuka
popup Snap (VA bank, GoPay, ShopeePay, QRIS, kartu, gerai retail). Status pembayaran diverifikasi server ke server:
- **Webhook**: di Dashboard Midtrans > Settings > Payment > Notification URL isi `https://DOMAIN-ANDA/midtrans/notification`
  (perlu URL publik; di lokal gunakan ngrok/Cloudflare Tunnel). Signature `sha512` dan nominal diperiksa.
- **Tanpa webhook** (localhost): tombol "Periksa status" dan redirect setelah bayar memanggil API status Midtrans.
- Pesanan kedaluwarsa/dibatalkan mengembalikan stok dan voucher. Jalankan `php artisan codicia:expire-orders` (jadwalkan per jam) untuk pesanan yang tidak pernah dibayar.
Akun uji sandbox: https://docs.midtrans.com/docs/testing-payment-on-sandbox

### 4 & 5. Pengiriman, resi acak, dan pelacakan
Pembeli memilih kurir saat checkout (`config/shipping.php`: JNE, J&T, SiCepat, AnterAja, JNE YES; tarif flat, bukan API ongkir).
Saat admin mengubah status ke **Dikirim**, resi dibuat otomatis, acak, unik, dan berformat sesuai kurir (mis. J&T `JP` + 10 digit).
Admin menambah update perjalanan paket (diambil kurir, hub, diantar, diterima) di `/admin/orders`. Pembeli melihat timeline di
halaman pesanan, dan siapa pun dapat melacak di `/lacak?resi=...` (tanpa menampilkan data pribadi).

## Performa (PageSpeed)
- Foto produk/aset dikonversi ke WebP responsif (`-400/-800/-1200/-1600.webp`, `srcset`, `width/height`). Jalankan
  `php artisan codicia:optimize-images` setelah menambah gambar manual; upload lewat admin otomatis dioptimalkan.
- CSS diminify ke `store.min.css`. Setelah mengedit `store.css`, jalankan `php artisan codicia:build-assets`.
- Tanpa request pihak ketiga, gambar LCP di-preload, tanpa N+1 query wishlist, HTML di-gzip, `.htaccess` memberi cache 1 tahun.
- Meta description, canonical, robots.txt, JSON-LD produk, landmark/ARIA untuk skor SEO dan Accessibility.
- Untuk pengujian: `APP_ENV=production`, `APP_DEBUG=false`, lalu `php artisan optimize`, dan uji lewat HTTPS publik (hosting atau tunnel).

## Database dan transaksi
Jalankan `php artisan migrate` (migrasi baru menambah kolom pembayaran/pengiriman, `shipment_events`, `password_reset_otps`).
Harga/total dihitung di server; stok dikunci dalam transaksi. Ulasan hanya untuk pembeli yang pesanannya selesai.

## Pengujian
`php vendor/phpunit/phpunit/phpunit` (butuh `pdo_sqlite`). Tes tidak memerlukan paket Mockery.
Cakupan: halaman, checkout+kurir, token Snap, webhook (signature/nominal/idempoten), kedaluwarsa+restock, resi acak per kurir,
pelacakan publik, OTP penuh, Google (akun baru/tautan/ditolak), hak akses.

## Sebelum produksi
`APP_ENV=production`, `APP_DEBUG=false`, HTTPS, `SESSION_SECURE_COOKIE=true`, `MIDTRANS_IS_PRODUCTION=true` dengan key production,
database user terbatas, webroot hanya `public/`. Jangan unggah `.env`. Ongkir masih tarif flat per kurir.
