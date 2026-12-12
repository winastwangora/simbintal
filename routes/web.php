<?php

use App\Modules\Akun\Http\Controllers\AktivasiController;
use App\Modules\Akun\Http\Controllers\BerkasKtpController;
use App\Modules\Akun\Http\Controllers\LupaSandiController;
use App\Modules\Akun\Http\Controllers\MasukController;
use App\Modules\Akun\Http\Controllers\PendaftaranController;
use App\Modules\Akun\Http\Controllers\VerifikasiOtpController;
use App\Modules\Konten\Http\Controllers\KontenPublikController;
use App\Modules\Konten\Http\Controllers\PratinjauController;
use App\Modules\Konten\Http\Controllers\SitemapController;
use App\Modules\Konten\Models\Konten;
use App\Modules\Laporan\Http\Controllers\LaporanController;
use App\Modules\Sk\Http\Controllers\SkController;
use App\Modules\Usulan\Http\Controllers\BerkasUsulanController;
use App\Modules\Usulan\Http\Controllers\CekStatusController;
use App\Modules\Verifikasi\Http\Controllers\VerifikasiDesaController;
use App\Modules\Verifikasi\Http\Controllers\VerifikasiKecamatanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $berita = Konten::tayang()->with('gambarUtama')->whereIn('tipe', ['berita', 'artikel', 'pengumuman'])->latest('terbit_pada')->limit(3)->get();

    return view('public.beranda', compact('berita'));
})->middleware('cache.halaman')->name('beranda');

// Halaman statis dikelola CMS (tipe halaman); teks bawaan dipakai bila belum diterbitkan.
foreach ([
    'profil' => ['Profil', 'Informasi kelembagaan Bagian Kesejahteraan Rakyat.'],
    'program' => ['Program', 'Program insentif Guru Ngaji dan Petugas Pemulasaran Jenazah.'],
    'layanan' => ['Layanan', 'Syarat dan panduan pendaftaran mandiri SIMBINTAL.'],
] as $slug => [$judul, $ringkas]) {
    Route::get("/{$slug}", fn () => app(KontenPublikController::class)->halaman($slug, $judul, $ringkas))->middleware('cache.halaman')->name($slug);
}

foreach (['berita', 'agenda', 'galeri', 'unduhan'] as $bagian) {
    Route::get("/{$bagian}", fn () => app(KontenPublikController::class)->daftar($bagian))->middleware('cache.halaman')->name($bagian);
    Route::get("/{$bagian}/{slug}", fn (string $slug) => app(KontenPublikController::class)->detail($bagian, $slug))->middleware('cache.halaman')->name("{$bagian}.detail");
}

Route::get('/cari', [KontenPublikController::class, 'cari'])->name('cari');

// W-03: cek status usulan tanpa masuk akun (nomor usulan + tanggal lahir). Tidak di-cache karena memuat token CSRF.
Route::get('/cek-status', [CekStatusController::class, 'form'])->name('cek-status');
Route::post('/cek-status', [CekStatusController::class, 'periksa'])->name('cek-status.periksa');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// CMS-09: pratinjau bertanda tangan. Rute diikat lewat ulid agar slug draf tidak perlu dibuka.
Route::middleware('signed')->prefix('pratinjau')->group(function () {
    Route::get('/{konten:ulid}', [PratinjauController::class, 'bingkai'])->name('pratinjau');
    Route::get('/{konten:ulid}/isi', [PratinjauController::class, 'isi'])->name('pratinjau.isi');
});

// AUTH-07, AUTH-12: aktivasi akun petugas; tautan bertanda tangan 72 jam dan sekali pakai (status).
Route::middleware('signed')->prefix('aktivasi')->group(function () {
    Route::get('/{user:ulid}', [AktivasiController::class, 'form'])->name('aktivasi');
    Route::post('/{user:ulid}', [AktivasiController::class, 'simpan'])->name('aktivasi.simpan');
});

// E5: pendaftaran mandiri pemohon, verifikasi kontak (OTP), dan masuk.
Route::middleware('guest')->group(function () {
    Route::get('/daftar', [PendaftaranController::class, 'form'])->name('daftar');
    Route::post('/daftar', [PendaftaranController::class, 'simpan'])->name('daftar.simpan');
    Route::get('/masuk', [MasukController::class, 'form'])->name('masuk');
    Route::post('/masuk', [MasukController::class, 'masuk'])->name('masuk.proses');
    Route::get('/masuk/dua-faktor', [MasukController::class, 'formDuaFaktor'])->name('masuk.dua-faktor');
    Route::post('/masuk/dua-faktor', [MasukController::class, 'duaFaktor'])->name('masuk.dua-faktor.proses');
    Route::get('/lupa-sandi', [LupaSandiController::class, 'form'])->name('sandi.lupa');
    Route::post('/lupa-sandi', [LupaSandiController::class, 'kirim'])->name('sandi.lupa.kirim');
    Route::get('/atur-ulang-sandi/{token}', [LupaSandiController::class, 'formAtur'])->name('sandi.atur-ulang');
    Route::post('/atur-ulang-sandi', [LupaSandiController::class, 'simpan'])->name('sandi.atur-ulang.simpan');
    Route::get('/verifikasi', [VerifikasiOtpController::class, 'form'])->name('verifikasi');
    Route::post('/verifikasi', [VerifikasiOtpController::class, 'simpan'])->name('verifikasi.simpan');
    Route::post('/verifikasi/kirim-ulang', [VerifikasiOtpController::class, 'kirimUlang'])->name('verifikasi.ulang');
});
Route::post('/keluar', [MasukController::class, 'keluar'])->middleware('auth')->name('keluar');

// SEC-05: foto KTP lewat tautan bertanda tangan (5 menit) dan sesi berwenang.
Route::get('/berkas/ktp/{pemohon}', BerkasKtpController::class)->middleware(['auth', 'signed'])->name('berkas.ktp');

Route::get('/berkas/berita-acara/{tahun}/{program}/{jenis}', [VerifikasiKecamatanController::class, 'berkasBa'])->middleware(['auth', 'signed'])->name('berkas.berita-acara');
Route::get('/berkas/surat/{tahun}/{program}/{jenis}', [VerifikasiDesaController::class, 'berkasSurat'])->middleware(['auth', 'signed'])->name('berkas.surat');
Route::get('/berkas/sk/{draf}/{jenis}', [SkController::class, 'berkas'])->middleware(['auth', 'signed'])->name('berkas.sk');
Route::get('/berkas/ekspor/{ekspor}', [LaporanController::class, 'unduh'])->middleware(['auth', 'signed'])->name('berkas.ekspor');
Route::get('/berkas/usulan/{berkas}', BerkasUsulanController::class)->middleware(['auth', 'signed'])->name('berkas.usulan');
