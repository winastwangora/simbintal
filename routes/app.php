<?php

use App\Modules\Akun\Http\Controllers\BerandaAppController;
use App\Modules\Akun\Http\Controllers\DuaFaktorController;
use Illuminate\Support\Facades\Route;

// Prefix /app dan middleware 'web' dipasang di bootstrap/app.php.
Route::middleware(['auth', 'dua.faktor'])->group(function () {
    Route::get('/', BerandaAppController::class)->name('app.beranda');

    Route::get('/dua-faktor/aktifkan', [DuaFaktorController::class, 'form'])->name('app.dua-faktor.aktifkan');
    Route::post('/dua-faktor/aktifkan', [DuaFaktorController::class, 'simpan'])->name('app.dua-faktor.simpan');
});
