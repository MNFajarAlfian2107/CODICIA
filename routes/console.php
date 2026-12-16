<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('codicia:admin', function () {
    $name = $this->ask('Nama admin');
    $email = strtolower(trim($this->ask('Email admin') ?? ''));
    $password = $this->secret('Password admin (minimal 10 karakter)');

    $v = Validator::make(compact('name', 'email', 'password'), [
        'name' => 'required|string|max:100',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:10|max:72',
    ]);

    if ($v->fails()) {
        foreach ($v->errors()->all() as $e) {
            $this->error($e);
        }

        return 1;
    }

    $u = new User(compact('name', 'email', 'password'));
    $u->role = 'admin';
    $u->save();

    $this->info('Admin berhasil dibuat. Login melalui /login.');

    return 0;
});

// Pembaruan paket otomatis (jalankan scheduler: php artisan schedule:work, atau Task Scheduler setiap menit).
Schedule::command('codicia:sync-shipments')->everyTenMinutes();
