<?php

use App\Modules\Konten\Http\Controllers\KontenPublikController;
use App\Modules\Konten\Http\Controllers\SitemapController;
use App\Modules\Konten\Models\Konten;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $berita = Konten::tayang()->whereIn('tipe', ['berita', 'artikel', 'pengumuman'])->latest('terbit_pada')->limit(3)->get();

    return view('public.beranda', compact('berita'));
})->name('beranda');

// Halaman statis dikelola CMS (tipe halaman); teks bawaan dipakai bila belum diterbitkan.
foreach ([
    'profil' => ['Profil', 'Informasi kelembagaan Bagian Kesejahteraan Rakyat.'],
    'program' => ['Program', 'Program insentif Guru Ngaji dan Petugas Pemulasaran Jenazah.'],
    'layanan' => ['Layanan', 'Syarat dan panduan pendaftaran mandiri SIMBINTAL.'],
] as $slug => [$judul, $ringkas]) {
    Route::get("/{$slug}", fn () => app(KontenPublikController::class)->halaman($slug, $judul, $ringkas))->name($slug);
}

foreach (['berita', 'agenda', 'galeri', 'unduhan'] as $bagian) {
    Route::get("/{$bagian}", fn () => app(KontenPublikController::class)->daftar($bagian))->name($bagian);
    Route::get("/{$bagian}/{slug}", fn (string $slug) => app(KontenPublikController::class)->detail($bagian, $slug))->name("{$bagian}.detail");
}

Route::get('/cari', [KontenPublikController::class, 'cari'])->name('cari');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
