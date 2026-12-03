<?php

namespace App\Modules\Verifikasi\Support;

use DomainException;
use Illuminate\Support\Facades\Http;

/** Mengubah HTML menjadi PDF lewat Gotenberg (kontainer terpisah, PRD 5). */
class KlienPdf
{
    public function dariHtml(string $html): string
    {
        $url = config('simbintal.gotenberg_url');

        if (! is_string($url) || $url === '') {
            throw new DomainException('Layanan pembuat PDF belum dikonfigurasi (GOTENBERG_URL).');
        }

        $respons = Http::timeout(60)->attach('files', $html, 'index.html')->post(rtrim($url, '/').'/forms/chromium/convert/html');

        if (! $respons->successful() || ! str_starts_with($respons->body(), '%PDF-')) {
            throw new DomainException('Pembuatan PDF gagal. Coba lagi beberapa saat.');
        }

        return $respons->body();
    }
}
