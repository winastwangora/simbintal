<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'public.beranda')->name('beranda');

// Halaman sementara; isi dikelola CMS pada rilis berikutnya (E4).
foreach ([
    'profil' => ['Profil', 'Informasi kelembagaan Bagian Kesejahteraan Rakyat.'],
    'program' => ['Program', 'Program insentif Guru Ngaji dan Petugas Pemulasaran Jenazah.'],
    'layanan' => ['Layanan', 'Syarat dan panduan pendaftaran mandiri SIMBINTAL.'],
    'berita' => ['Berita', 'Berita dan pengumuman Bagian Kesra.'],
    'agenda' => ['Agenda', 'Agenda kegiatan Bagian Kesra.'],
    'galeri' => ['Galeri', 'Galeri foto dan video kegiatan.'],
    'unduhan' => ['Unduhan', 'Dokumen dan formulir yang dapat diunduh.'],
] as $slug => [$judul, $ringkas]) {
    Route::view("/{$slug}", 'public.halaman', compact('judul', 'ringkas'))->name($slug);
}
