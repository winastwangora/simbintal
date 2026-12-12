<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons web. Content-Security-Policy berlaku di situs publik dan /app: skrip hanya dari
 * berkas sendiri ditambah hash satu skrip inline (penanda no-js), karena halaman publik di-cache sehingga nonce tidak
 * dipakai. Panel /admin (Filament/Livewire), Horizon, dan dokumentasi API memakai skrip inline bawaan vendor sehingga
 * dikecualikan; begitu pula saat server dev Vite berjalan.
 */
class SecurityHeaders
{
    public const SKRIP_NO_JS = "document.documentElement.classList.remove('no-js')";

    private const TANPA_CSP = ['admin', 'admin/*', 'horizon', 'horizon/*', 'livewire*', 'filament/*', 'docs/*', '_scramble/*'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response->headers->has('X-Frame-Options')) {
            $response->headers->set('X-Frame-Options', 'DENY');
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (! $request->is(...self::TANPA_CSP) && ! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', self::csp($response->headers->get('X-Frame-Options') === 'SAMEORIGIN'));
        }

        return $response;
    }

    public static function csp(bool $bolehDibingkaiSendiri = false): string
    {
        $hash = "'sha256-".base64_encode(hash('sha256', self::SKRIP_NO_JS, true))."'";

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' {$hash}",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-src 'self'",
            "frame-ancestors '".($bolehDibingkaiSendiri ? 'self' : 'none')."'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }
}
