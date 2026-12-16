<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController
{
    public function authenticate(Request $r)
    {
        $d = $r->validate([
            'identity' => 'required|string|max:150',
            'password' => 'required|string|max:72',
        ]);

        $id = trim($d['identity']);
        $field = filter_var($id, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if (Auth::attempt([
            $field => $field === 'email' ? strtolower($id) : $id,
            'password' => $d['password'],
        ], $r->boolean('remember'))) {

            $r->session()->regenerate();

            // Admin menuju dashboard, pengguna biasa kembali ke halaman tujuan semula.
            if ($r->user()->role === 'admin') {
                return redirect()->route('admin.index');
            }

            return redirect()->intended(route('home'))
                ->with('success', 'Berhasil masuk. Selamat datang!');
        }

        return back()
            ->withErrors(['identity' => 'Email, nomor HP, atau kata sandi tidak sesuai.'])
            ->with('auth_panel', 'login')
            ->onlyInput('identity');
    }

    public function store(Request $r)
    {
        $r->merge(['email' => strtolower(trim((string) $r->email))]);

        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users',
            'phone' => 'nullable|regex:/^[0-9+]{8,16}$/|unique:users',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);

        $u = User::create($d);

        Auth::login($u);
        $r->session()->regenerate();

        return redirect()->intended(route('home'))->with('success', 'Akun berhasil dibuat.');
    }

    public function logout(Request $r)
    {
        Auth::logout();

        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home');
    }
}
