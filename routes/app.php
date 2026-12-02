<?php

use App\Modules\Akun\Http\Controllers\BerandaAppController;
use App\Modules\Akun\Http\Controllers\DuaFaktorController;
use App\Modules\Akun\Http\Controllers\PerbaikiAkunController;
use App\Modules\Akun\Http\Controllers\VerifikasiAkunController;
use App\Modules\Usulan\Http\Controllers\UsulanController;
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

    // Pemohon memperbaiki akun yang ditandai perlu_perbaikan.
    Route::get('/akun/perbaiki', [PerbaikiAkunController::class, 'form'])->name('app.akun.perbaiki');
    Route::post('/akun/perbaiki', [PerbaikiAkunController::class, 'simpan'])->name('app.akun.perbaiki.simpan');

    // E6: usulan milik pemohon.
    Route::middleware('can:buat-usulan')->prefix('usulan')->group(function () {
        Route::get('/', [UsulanController::class, 'tampil'])->name('app.usulan');
        Route::put('/draf', [UsulanController::class, 'simpanDraf'])->name('app.usulan.draf');
        Route::post('/berkas/{jenis}', [UsulanController::class, 'unggah'])->name('app.usulan.berkas');
        Route::post('/pernyataan', [UsulanController::class, 'setuju'])->name('app.usulan.pernyataan');
        Route::post('/kirim', [UsulanController::class, 'kirim'])->name('app.usulan.kirim');
    });
});
