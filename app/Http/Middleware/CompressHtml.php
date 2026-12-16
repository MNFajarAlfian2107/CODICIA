<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Kompres respons HTML dengan gzip bila server (Apache/Nginx) belum melakukannya.
 * Berguna saat memakai "php artisan serve" atau tunnel (ngrok) untuk uji PageSpeed.
 */
class CompressHtml
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (
            function_exists('gzencode')
            && !$response->headers->has('Content-Encoding')
            && str_contains((string) $request->header('Accept-Encoding'), 'gzip')
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && !$response instanceof \Symfony\Component\HttpFoundation\StreamedResponse
            && !$response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse
            && strlen((string) $response->getContent()) > 1024
        ) {
            $response->setContent(gzencode($response->getContent(), 6));
            $response->headers->set('Content-Encoding', 'gzip');
            $response->headers->set('Vary', 'Accept-Encoding');
            $response->headers->remove('Content-Length');
        }

        return $response;
    }
}
