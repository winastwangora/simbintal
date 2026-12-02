<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Actions\KelolaOtp;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PendaftaranController
{
    public function form(): View
    {
        abort_unless(config('simbintal.pendaftaran_aktif'), 404);

        return view('auth.daftar', [
            'desa' => DesaKelurahan::with('kecamatan:id,nama')->where('aktif', true)->orderBy('kecamatan_id')->orderBy('nama')->get(['id', 'kecamatan_id', 'nama', 'jenis'])->groupBy(fn ($d) => $d->kecamatan->nama),
            'program' => ProgramInsentif::opsi(),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        abort_unless(config('simbintal.pendaftaran_aktif'), 404);

        // Pembatasan per IP: pendaftaran massal otomatis.
        $kunci = 'daftar:'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 10)) {
            return back()->withInput($request->except(['sandi', 'sandi_confirmation']))->withErrors(['umum' => 'Terlalu banyak percobaan pendaftaran dari jaringan Anda. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.']);
        }
        RateLimiter::hit($kunci, 3600);

        $berkas = $request->file('ktp');

        if ($berkas === null || ! $berkas->isValid()) {
            return back()->withInput($request->except(['sandi', 'sandi_confirmation']))->withErrors([
                'ktp' => $berkas === null ? 'Foto KTP-el wajib diunggah.' : 'Foto KTP gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB, lalu coba lagi.',
            ]);
        }

        try {
            $user = app(DaftarPemohon::class)->jalankan($request->only(['nik', 'nama', 'email', 'no_ponsel', 'desa_kelurahan_id', 'program', 'sandi', 'sandi_confirmation', 'setuju']), (string) $berkas->get());
        } catch (ValidationException $e) {
            return back()->withInput($request->except(['sandi', 'sandi_confirmation']))->withErrors($e->errors());
        } catch (DomainException $e) {
            $kolom = str_contains($e->getMessage(), 'KTP') ? 'ktp' : 'umum';

            return back()->withInput($request->except(['sandi', 'sandi_confirmation']))->withErrors([$kolom => $e->getMessage()]);
        }

        app(KelolaOtp::class)->kirim($user);
        $request->session()->regenerate();
        $request->session()->put('otp_pengguna', $user->ulid);

        return redirect()->route('verifikasi')->with('status', 'Akun dibuat. Kami mengirim kode verifikasi ke surel Anda.');
    }
}
