<?php

namespace App\Http\Controllers;

use App\Mail\PasswordOtpMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PasswordResetOtpController
{
    private const OTP_MINUTES = 5;      // masa berlaku OTP
    private const RESET_MINUTES = 10;   // waktu mengisi sandi baru setelah OTP benar

    private function to(string $panel)
    {
        return redirect('/')->with('auth_panel', $panel);
    }

    /** a***@gmail.com — untuk ditampilkan tanpa membocorkan alamat lengkap. */
    private function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return substr($name, 0, 1) . str_repeat('*', max(2, strlen($name) - 1)) . '@' . $domain;
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:150']);
        $email = strtolower(trim($data['email']));

        $emailKey = 'password-otp:' . $email;
        $ipKey = 'password-otp-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($emailKey, 3) || RateLimiter::tooManyAttempts($ipKey, 10)) {
            return $this->to('forgot')->withErrors(['otp' => 'Terlalu banyak permintaan. Coba lagi beberapa menit lagi.']);
        }

        RateLimiter::hit($emailKey, 600);
        RateLimiter::hit($ipKey, 600);

        $user = User::where('email', $email)->first();

        // Email belum terdaftar: tidak ada OTP yang dibuat dan tidak ada email yang dikirim.
        // Pesan dibuat jujur agar tidak terjadi "sudah dikirim" padahal email tidak pernah terkirim.
        if (!$user) {
            return $this->to('forgot')->withErrors([
                'otp' => 'Email ini belum terdaftar di CODICIA. Gunakan email yang dipakai saat mendaftar, atau daftar akun baru.',
            ]);
        }

        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_otps')->updateOrInsert(
            ['email' => $email],
            [
                'otp_hash' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::OTP_MINUTES),
                'verified_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        try {
            Mail::to($email)->send(new PasswordOtpMail($user->name, $otp, self::OTP_MINUTES));
        } catch (\Throwable $e) {
            report($e);

            // OTP yang tidak sampai ke pengguna dihapus agar tidak membingungkan.
            DB::table('password_reset_otps')->where('email', $email)->delete();

            // Detail teknis (mis. login SMTP Gmail salah) hanya tampil saat APP_DEBUG=true.
            $detail = config('app.debug') ? ' Detail: ' . Str::limit($e->getMessage(), 180) : '';

            return $this->to('forgot')->withErrors([
                'otp' => 'Email belum dapat dikirim. Silakan coba lagi.' . $detail,
            ]);
        }

        return $this->to('otp')
            ->with('status', 'Kode OTP 6 digit sudah dikirim ke ' . $this->maskEmail($email) . '. Cek kotak masuk atau folder spam.')
            ->with('otp_email', $email);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:150',
            'otp' => 'required|digits:6',
        ]);

        $email = strtolower(trim($data['email']));

        $verified = DB::transaction(function () use ($email, $data) {
            $record = DB::table('password_reset_otps')->where('email', $email)->lockForUpdate()->first();

            if (
                !$record
                || now()->greaterThanOrEqualTo(Carbon::parse($record->expires_at))
                || $record->verified_at !== null
                || $record->attempts >= 5
            ) {
                return false;
            }

            if (!Hash::check($data['otp'], $record->otp_hash)) {
                DB::table('password_reset_otps')->where('email', $email)->increment('attempts');

                return false;
            }

            // OTP benar: beri waktu tambahan untuk mengisi sandi baru.
            DB::table('password_reset_otps')->where('email', $email)->update([
                'verified_at' => now(),
                'expires_at' => now()->addMinutes(self::RESET_MINUTES),
                'updated_at' => now(),
            ]);

            return true;
        });

        if (!$verified) {
            return $this->to('otp')
                ->withErrors(['otp' => 'Kode OTP salah, kedaluwarsa, atau sudah digunakan.'])
                ->with('otp_email', $email);
        }

        $request->session()->put('password_reset_email', $email);

        return $this->to('reset')->with('status', 'Email terverifikasi. Silakan buat kata sandi baru.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['password' => 'required|string|min:8|max:72|confirmed']);

        $email = $request->session()->get('password_reset_email');

        if (!$email) {
            return $this->to('forgot')->withErrors(['otp' => 'Silakan verifikasi email terlebih dahulu.']);
        }

        $record = DB::table('password_reset_otps')
            ->where('email', $email)
            ->whereNotNull('verified_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$record) {
            $request->session()->forget('password_reset_email');

            return $this->to('forgot')->withErrors(['otp' => 'Sesi verifikasi kedaluwarsa. Silakan minta OTP baru.']);
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            $request->session()->forget('password_reset_email');

            return $this->to('forgot');
        }

        $user->password = $data['password'];     // di-hash otomatis oleh cast model
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        if (!$user->email_verified_at) {
            $user->email_verified_at = now();    // pemilik terbukti menerima email ini
        }
        $user->save();

        DB::table('password_reset_otps')->where('email', $email)->delete();
        $request->session()->forget('password_reset_email');
        RateLimiter::clear('password-otp:' . $email);

        return $this->to('login')->with('status', 'Kata sandi berhasil diubah. Silakan masuk kembali.');
    }
}
