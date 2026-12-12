<?php

namespace App\Modules\Usulan\Http\Controllers;

use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Models\Usulan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * W-03 (UC-08): pemohon melacak usulan tanpa masuk akun, memakai nomor usulan dan tanggal lahir; NIK tidak diminta.
 * Hasil hanya memuat status, wilayah, dan tanggal tiap tahap (tanpa nama, NIK, atau catatan verifikator). Percobaan
 * dibatasi per alamat IP dan per nomor agar tanggal lahir tidak dapat ditebak.
 */
class CekStatusController
{
    private const GALAT = 'Nomor usulan atau tanggal lahir tidak cocok.';

    public function form(): View
    {
        return view('public.cek-status', ['hasil' => null]);
    }

    public function periksa(Request $request): View
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:20'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d'],
        ], ['*.required' => 'Wajib diisi.', 'tanggal_lahir.date_format' => 'Isi tanggal lahir dengan benar.']);

        $nomor = strtoupper(trim($data['nomor']));
        $kunci = ['cek-status:ip:'.$request->ip() => 20, 'cek-status:nomor:'.hash('sha256', $nomor) => 5];

        foreach ($kunci as $k => $maks) {
            if (RateLimiter::tooManyAttempts($k, $maks)) {
                throw ValidationException::withMessages(['nomor' => 'Terlalu banyak percobaan. Coba lagi dalam '.ceil(RateLimiter::availableIn($k) / 60).' menit.']);
            }
        }

        $usulan = Usulan::withoutGlobalScopes()->with(['desaKelurahan.kecamatan', 'riwayat'])->where('nomor', $nomor)->first();
        $pemohon = $usulan === null ? null : Pemohon::withoutGlobalScopes()->find($usulan->pemohon_id);

        if ($pemohon === null || $pemohon->tanggalLahir()?->toDateString() !== Carbon::parse($data['tanggal_lahir'])->toDateString()) {
            foreach ($kunci as $k => $maks) {
                RateLimiter::hit($k, 900);
            }

            throw ValidationException::withMessages(['nomor' => self::GALAT]);
        }

        return view('public.cek-status', ['hasil' => $usulan]);
    }
}
