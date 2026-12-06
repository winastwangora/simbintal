<?php

namespace App\Modules\Konten\Http\Controllers;

use App\Modules\Konten\Enums\TipeKonten;
use App\Modules\Konten\Models\Konten;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class KontenPublikController
{
    private const DAFTAR = [
        'berita' => ['Berita', [TipeKonten::Berita, TipeKonten::Artikel, TipeKonten::Pengumuman]],
        'agenda' => ['Agenda', [TipeKonten::Agenda]],
        'galeri' => ['Galeri', [TipeKonten::Galeri]],
        'unduhan' => ['Unduhan', [TipeKonten::Dokumen]],
    ];

    public function daftar(string $bagian): View
    {
        [$judul, $tipe] = self::DAFTAR[$bagian];

        $daftar = Konten::tayang()
            ->with('gambarUtama')
            ->whereIn('tipe', array_map(fn ($t) => $t->value, $tipe))
            ->latest('terbit_pada')
            ->paginate(10);

        return view('public.daftar', compact('judul', 'bagian', 'daftar'));
    }

    public function detail(string $bagian, string $slug): View
    {
        [, $tipe] = self::DAFTAR[$bagian];

        $konten = Konten::tayang()
            ->with('gambarUtama')
            ->whereIn('tipe', array_map(fn ($t) => $t->value, $tipe))
            ->where('slug', $slug)
            ->firstOrFail();

        return view('public.konten', compact('konten'));
    }

    public function halaman(string $slug, string $judul, string $ringkas): View
    {
        $konten = Konten::tayang()->with('gambarUtama')->where('tipe', TipeKonten::Halaman->value)->where('slug', $slug)->first();

        return $konten
            ? view('public.konten', compact('konten'))
            : view('public.halaman', compact('judul', 'ringkas'));
    }

    public function cari(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $hasil = mb_strlen($q) >= 3
            ? Konten::tayang()->with('gambarUtama')->cari($q)->latest('terbit_pada')->paginate(10)->withQueryString()
            : null;

        return view('public.cari', compact('q', 'hasil'));
    }
}
