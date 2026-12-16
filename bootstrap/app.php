<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
 ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
 ->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias(['admin' => \App\Http\Middleware\AdminOnly::class]);
    // Webhook Midtrans datang dari server Midtrans (tanpa token CSRF); dilindungi signature_key.
    $middleware->validateCsrfTokens(except: ['midtrans/notification']);
    // Percaya header proxy (ngrok/Cloudflare/hosting) agar URL https tidak jadi "mixed content".
    $middleware->trustProxies(at: '*');
    $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    $middleware->append(\App\Http\Middleware\CompressHtml::class);
 })
 ->withExceptions(function (Exceptions $exceptions): void {})->create();
