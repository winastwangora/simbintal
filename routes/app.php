<?php

use App\Modules\Akun\Http\Controllers\BerandaAppController;
use App\Modules\Akun\Http\Controllers\DuaFaktorController;
use App\Modules\Akun\Http\Controllers\PerbaikiAkunController;
use App\Modules\Akun\Http\Controllers\UbahSandiController;
use App\Modules\Akun\Http\Controllers\VerifikasiAkunController;
use App\Modules\Laporan\Http\Controllers\LaporanController;
use App\Modules\Notifikasi\Http\Controllers\NotifikasiController;
use App\Modules\Sk\Http\Controllers\SkController;
use App\Modules\Usulan\Http\Controllers\UsulanController;
use App\Modules\Verifikasi\Http\Controllers\VerifikasiDesaController;
use App\Modules\Verifikasi\Http\Controllers\VerifikasiKabupatenController;
use App\Modules\Verifikasi\Http\Controllers\VerifikasiKecamatanController;
use Illuminate\Support\Facades\Route;

// Prefix /app dan middleware 'web' dipasang di bootstrap/app.php.
Route::middleware(['auth', 'dua.faktor'])->group(function () {
    Route::get('/', BerandaAppController::class)->name('app.beranda');

    Route::get('/dua-faktor/aktifkan', [DuaFaktorController::class, 'form'])->name('app.dua-faktor.aktifkan');
    Route::post('/dua-faktor/aktifkan', [DuaFaktorController::class, 'simpan'])->name('app.dua-faktor.simpan');

    // US-5.4: verifikasi akun pemohon oleh operator desa/kelurahan.
    Route::middleware('can:verifikasi-akun-pemohon')->prefix('verifikasi-akun')->group(function () {
        Route::get('/', [VerifikasiAkunController::class, 'index'])->name('app.verifikasi-akun');
        Route::get('/{pemohon}', [VerifikasiAkunController::class, 'tampil'])->name('app.verifikasi-akun.tampil');
        Route::post('/{pemohon}', [VerifikasiAkunController::class, 'putuskan'])->name('app.verifikasi-akun.putuskan');
    });

    // E8: verifikasi desa/kelurahan (pilih sesuai kuota, surat pengantar, ajukan).
    Route::middleware('can:verifikasi-desa')->prefix('verifikasi-desa')->group(function () {
        Route::get('/', [VerifikasiDesaController::class, 'index'])->name('app.verifikasi-desa');
        Route::get('/surat/{program}', [VerifikasiDesaController::class, 'surat'])->name('app.verifikasi-desa.surat');
        Route::post('/surat/{program}/buat', [VerifikasiDesaController::class, 'buatSurat'])->name('app.verifikasi-desa.surat.buat');
        Route::post('/surat/{program}/unggah', [VerifikasiDesaController::class, 'unggahSurat'])->name('app.verifikasi-desa.surat.unggah');
        Route::post('/surat/{program}/ajukan', [VerifikasiDesaController::class, 'ajukan'])->name('app.verifikasi-desa.ajukan');
        Route::post('/surat/{program}/tutup', [VerifikasiDesaController::class, 'tutup'])->name('app.verifikasi-desa.tutup');
        Route::get('/{usulan}', [VerifikasiDesaController::class, 'tampil'])->name('app.verifikasi-desa.tampil');
        Route::post('/{usulan}/pilih', [VerifikasiDesaController::class, 'pilih'])->name('app.verifikasi-desa.pilih');
        Route::post('/{usulan}/batal', [VerifikasiDesaController::class, 'batalPilih'])->name('app.verifikasi-desa.batal');
        Route::post('/{usulan}/kembalikan', [VerifikasiDesaController::class, 'kembalikan'])->name('app.verifikasi-desa.kembalikan');
    });

    // E9: verifikasi kecamatan (Kasi PMD, Camat, MUI Kecamatan); otorisasi per peran di controller dan Action.
    Route::prefix('verifikasi-kecamatan')->group(function () {
        Route::get('/', [VerifikasiKecamatanController::class, 'index'])->name('app.verifikasi-kecamatan');
        Route::get('/rekap/{program}', [VerifikasiKecamatanController::class, 'rekap'])->name('app.verifikasi-kecamatan.rekap');
        Route::post('/rekap/{program}/berita-acara', [VerifikasiKecamatanController::class, 'buatBa'])->name('app.verifikasi-kecamatan.ba.buat');
        Route::post('/rekap/{program}/berita-acara/unggah', [VerifikasiKecamatanController::class, 'unggahBa'])->name('app.verifikasi-kecamatan.ba.unggah');
        Route::post('/rekap/{program}/tutup', [VerifikasiKecamatanController::class, 'tutupRekap'])->name('app.verifikasi-kecamatan.tutup');
        Route::get('/{usulan}', [VerifikasiKecamatanController::class, 'tampil'])->name('app.verifikasi-kecamatan.tampil');
        Route::post('/{usulan}/putuskan', [VerifikasiKecamatanController::class, 'putuskan'])->name('app.verifikasi-kecamatan.putuskan');
        Route::post('/{usulan}/rekomendasi', [VerifikasiKecamatanController::class, 'rekomendasi'])->name('app.verifikasi-kecamatan.rekomendasi');
    });

    // E12: laporan rekap, dasbor pimpinan, ekspor (otorisasi di controller dan Action).
    Route::get('/laporan', [LaporanController::class, 'index'])->name('app.laporan');
    Route::post('/laporan/ekspor', [LaporanController::class, 'ekspor'])->name('app.laporan.ekspor');
    Route::get('/dasbor', [LaporanController::class, 'dasbor'])->name('app.dasbor');

    // E12: pemberitahuan dalam aplikasi (lonceng).
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('app.notifikasi');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('app.notifikasi.baca-semua');
    Route::post('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])->name('app.notifikasi.baca');

    // E11: draf SK, templat, SK bertanda tangan (Admin Kesra; otorisasi di controller dan Action).
    Route::prefix('sk')->group(function () {
        Route::get('/{program}', [SkController::class, 'index'])->name('app.sk');
        Route::post('/{program}/draf', [SkController::class, 'buat'])->name('app.sk.buat');
        Route::post('/{program}/templat', [SkController::class, 'unggahTemplat'])->name('app.sk.templat');
        Route::post('/draf/{draf}/unggah', [SkController::class, 'unggahSk'])->name('app.sk.unggah-sk');
    });

    // E10: validasi kabupaten (Admin Kesra), persetujuan MUI Kabupaten, validasi massal, kunci nominatif.
    Route::prefix('verifikasi-kabupaten')->group(function () {
        Route::get('/', [VerifikasiKabupatenController::class, 'index'])->name('app.verifikasi-kabupaten');
        Route::post('/massal', [VerifikasiKabupatenController::class, 'setujuiMassal'])->name('app.verifikasi-kabupaten.massal');
        Route::get('/nominatif/{program}', [VerifikasiKabupatenController::class, 'nominatif'])->name('app.verifikasi-kabupaten.nominatif');
        Route::get('/nominatif/{program}/progres', [VerifikasiKabupatenController::class, 'progres'])->name('app.verifikasi-kabupaten.progres');
        Route::post('/nominatif/{program}/validasi-massal', [VerifikasiKabupatenController::class, 'jalankanValidasiMassal'])->name('app.verifikasi-kabupaten.validasi-massal');
        Route::post('/nominatif/{program}/kunci', [VerifikasiKabupatenController::class, 'kunci'])->name('app.verifikasi-kabupaten.kunci');
        Route::post('/nominatif/{program}/buka-kunci', [VerifikasiKabupatenController::class, 'bukaKunci'])->name('app.verifikasi-kabupaten.buka-kunci');
        Route::get('/temuan/{program}', [VerifikasiKabupatenController::class, 'temuan'])->name('app.verifikasi-kabupaten.temuan');
        Route::get('/{usulan}', [VerifikasiKabupatenController::class, 'tampil'])->name('app.verifikasi-kabupaten.tampil');
        Route::post('/{usulan}/putuskan', [VerifikasiKabupatenController::class, 'putuskan'])->name('app.verifikasi-kabupaten.putuskan');
        Route::post('/{usulan}/mui', [VerifikasiKabupatenController::class, 'setujuiMui'])->name('app.verifikasi-kabupaten.mui');
        Route::post('/{usulan}/klarifikasi', [VerifikasiKabupatenController::class, 'klarifikasi'])->name('app.verifikasi-kabupaten.klarifikasi');
        Route::post('/{usulan}/gugurkan', [VerifikasiKabupatenController::class, 'gugurkan'])->name('app.verifikasi-kabupaten.gugurkan');
    });

    // Pemohon memperbaiki akun yang ditandai perlu_perbaikan.
    Route::get('/akun/perbaiki', [PerbaikiAkunController::class, 'form'])->name('app.akun.perbaiki');
    Route::post('/akun/perbaiki', [PerbaikiAkunController::class, 'simpan'])->name('app.akun.perbaiki.simpan');

    Route::get('/akun/sandi', [UbahSandiController::class, 'form'])->name('app.akun.sandi');
    Route::post('/akun/sandi', [UbahSandiController::class, 'simpan'])->name('app.akun.sandi.simpan');

    // E6: usulan milik pemohon.
    Route::middleware('can:buat-usulan')->prefix('usulan')->group(function () {
        Route::get('/', [UsulanController::class, 'tampil'])->name('app.usulan');
        Route::put('/draf', [UsulanController::class, 'simpanDraf'])->name('app.usulan.draf');
        Route::post('/berkas/{jenis}', [UsulanController::class, 'unggah'])->name('app.usulan.berkas');
        Route::post('/pernyataan', [UsulanController::class, 'setuju'])->name('app.usulan.pernyataan');
        Route::post('/kirim', [UsulanController::class, 'kirim'])->name('app.usulan.kirim');
        Route::post('/ajukan-ulang', [UsulanController::class, 'ajukanUlang'])->name('app.usulan.ajukan-ulang');
    });
});
