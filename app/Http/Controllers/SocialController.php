<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialController
{
    /** Kembali ke beranda dengan popup login terbuka dan pesan galat. */
    private function fail(string $message)
    {
        return redirect('/')
            ->withErrors(['identity' => $message])
            ->with('auth_panel', 'login');
    }

    private function configured(string $provider): bool
    {
        return config("services.$provider.client_id")
            && config("services.$provider.client_secret")
            && config("services.$provider.redirect");
    }

    public function redirect(string $provider)
    {
        if (!$this->configured($provider)) {
            return $this->fail(ucfirst($provider) . ' login belum dikonfigurasi. Isi GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, dan GOOGLE_REDIRECT_URI di .env lalu jalankan php artisan config:clear.');
        }

        $driver = Socialite::driver($provider);

        // Selalu tampilkan pemilih akun Google agar pengguna dapat memilih akun lain.
        if ($provider === 'google') {
            $driver = $driver->with(['prompt' => 'select_account']);
        }

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        if (!$this->configured($provider)) {
            return $this->fail(ucfirst($provider) . ' login belum dikonfigurasi.');
        }

        // Pengguna menekan "Batal" di layar persetujuan Google.
        if ($request->has('error')) {
            return $this->fail('Login Google dibatalkan.');
        }

        try {
            $social = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            report($e);

            return $this->fail('Login Google gagal. Silakan coba kembali.');
        }

        $id = (string) $social->getId();
        if ($id === '') {
            return $this->fail('Identitas akun Google tidak ditemukan.');
        }

        $field = $provider . '_id';
        $user = User::where($field, $id)->first();

        if (!$user) {
            $email = strtolower(trim((string) $social->getEmail()));

            $verified = filter_var(
                $social->user['email_verified'] ?? $social->user['verified_email'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || ($provider === 'google' && !$verified)) {
                return $this->fail('Email akun Google tidak valid atau belum terverifikasi.');
            }

            $existing = User::where('email', $email)->first();

            if ($existing) {
                // Email Google sudah diverifikasi Google, jadi aman ditautkan ke akun lokal yang sama.
                // Jika akun lokal belum pernah diverifikasi emailnya, sandinya diganti acak agar
                // siapa pun yang mendaftar lebih dulu dengan email ini tidak bisa terus masuk.
                // Pemilik asli tetap bisa masuk lewat Google atau "Lupa kata sandi".
                if ($existing->{$field}) {
                    return $this->fail('Email ini sudah terhubung ke akun Google lain.');
                }
                if (!$existing->email_verified_at) {
                    $existing->password = Str::random(48);
                    $existing->email_verified_at = now();
                }
                $existing->{$field} = $id;
                $existing->save();
                $user = $existing;
            } else {
                try {
                    $user = new User([
                        'name' => Str::limit($social->getName() ?: 'Pelanggan CODICIA', 100, ''),
                        'email' => $email,
                        'password' => Str::random(48),
                    ]);
                    $user->{$field} = $id;
                    $user->email_verified_at = now();
                    $user->save();
                } catch (QueryException $e) {
                    report($e);

                    return $this->fail('Akun tidak dapat dibuat. Silakan coba lagi.');
                }
            }
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect()->route('admin.index');
        }

        return redirect()->intended(route('home'))->with('success', 'Berhasil masuk dengan Google.');
    }
}
