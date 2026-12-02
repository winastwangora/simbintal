<?php

namespace App\Http\Middleware;

use App\Modules\Konten\Support\CacheHalaman;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/** Menyimpan badan respons halaman publik (tamu, GET, status 200). Cookie tidak ikut disimpan. */
class CacheHalamanPublik
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! CacheHalaman::aktif() || ! $request->isMethod('GET') || $request->user() !== null) {
            return $next($request);
        }

        $kunci = CacheHalaman::kunci($request);

        /** @var array{isi: string, tipe: string}|null $tersimpan */
        $tersimpan = Cache::get($kunci);

        if ($tersimpan !== null) {
            return response($tersimpan['isi'], 200, ['Content-Type' => $tersimpan['tipe'], 'X-Cache' => 'HIT']);
        }

        $response = $next($request);

        if ($response->getStatusCode() !== 200 || $this->memuatTokenPengunjung((string) $response->getContent())) {
            // Galat, pengalihan, dan halaman yang memuat token per pengunjung tidak disimpan.
            $response->headers->set('X-Cache', 'BYPASS');

            return $response;
        }

        Cache::put($kunci, [
            'isi' => (string) $response->getContent(),
            'tipe' => (string) $response->headers->get('Content-Type', 'text/html; charset=UTF-8'),
        ], CacheHalaman::ttl());

        $response->headers->set('X-Cache', 'MISS');

        return $response;
    }

    /** Token CSRF di HTML tidak boleh dibagikan ke pengunjung lain lewat cache. */
    private function memuatTokenPengunjung(string $html): bool
    {
        return str_contains($html, 'name="_token"')
            || str_contains($html, 'name="csrf-token"')
            || str_contains($html, 'data-csrf=');
    }
}
