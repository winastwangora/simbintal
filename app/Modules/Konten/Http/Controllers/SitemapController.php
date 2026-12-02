<?php

namespace App\Modules\Konten\Http\Controllers;

use App\Modules\Konten\Enums\TipeKonten;
use App\Modules\Konten\Models\Konten;
use Illuminate\Http\Response;

class SitemapController
{
    private const BAGIAN = [
        'berita' => ['berita', 'artikel', 'pengumuman'],
        'agenda' => ['agenda'],
        'galeri' => ['galeri'],
        'unduhan' => ['dokumen'],
    ];

    public function sitemap(): Response
    {
        $url = [];
        foreach (['/', '/profil', '/program', '/layanan', '/berita', '/agenda', '/galeri', '/unduhan'] as $p) {
            $url[] = [url($p), null];
        }

        foreach (Konten::tayang()->get(['tipe', 'slug', 'updated_at']) as $k) {
            $tipe = $k->tipe;
            $jalur = $tipe === TipeKonten::Halaman
                ? '/'.$k->slug
                : '/'.(array_key_first(array_filter(self::BAGIAN, fn ($t) => in_array($tipe->value, $t, true))) ?? 'berita').'/'.$k->slug;

            if ($tipe === TipeKonten::Halaman && in_array($k->slug, ['profil', 'program', 'layanan'], true)) {
                continue; // sudah tercantum
            }

            $url[] = [url($jalur), $k->updated_at?->toAtomString()];
        }

        return response()->view('public.sitemap', compact('url'), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $isi = "User-agent: *\nDisallow: /app\nDisallow: /admin\nDisallow: /api\nAllow: /\n\nSitemap: ".url('/sitemap.xml')."\n";

        return response($isi, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
