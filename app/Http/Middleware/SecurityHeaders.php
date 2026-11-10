<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Header Keamanan Dasar Kepatuhan Privasi
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');

        // HSTS (HTTP Strict Transport Security) pada lingkungan produksi atau HTTPS
        if (app()->isProduction() || $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Hapus header pengungkapan teknologi server
        $response->headers->remove('X-Powered-By');
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        // CSP khusus halaman pembayaran Midtrans Snap (hanya pada route pembayaran)
        if ($request->is('dashboard/pembayaran/*')) {
            $csp = "default-src 'self' 'unsafe-inline'; "
                ."script-src 'self' 'unsafe-inline' 'unsafe-eval' https://app.sandbox.midtrans.com https://app.midtrans.com; "
                ."frame-src 'self' https://app.sandbox.midtrans.com https://app.midtrans.com; "
                ."connect-src 'self' https://app.sandbox.midtrans.com https://app.midtrans.com https://api.sandbox.midtrans.com https://api.midtrans.com; "
                ."img-src 'self' data: https:; "
                ."style-src 'self' 'unsafe-inline' https://fonts.bunny.net; "
                ."font-src 'self' https://fonts.bunny.net;";
            $response->headers->set('Content-Security-Policy', $csp);
        }

        // CSP khusus halaman pembayaran Midtrans Snap (hanya pada route pembayaran)
        if ($request->is('dashboard/pembayaran/*')) {
            $csp = "default-src 'self' 'unsafe-inline'; "
                ."script-src 'self' 'unsafe-inline' 'unsafe-eval' https://app.sandbox.midtrans.com https://app.midtrans.com; "
                ."frame-src 'self' https://app.sandbox.midtrans.com https://app.midtrans.com; "
                ."connect-src 'self' https://app.sandbox.midtrans.com https://app.midtrans.com https://api.sandbox.midtrans.com https://api.midtrans.com; "
                ."img-src 'self' data: https:; "
                ."style-src 'self' 'unsafe-inline' https://fonts.bunny.net; "
                ."font-src 'self' https://fonts.bunny.net;";
            $response->headers->set('Content-Security-Policy', $csp);
        }

        return $response;
    }
}
