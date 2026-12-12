<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Actions\KelolaOtp;
use App\Modules\Akun\Actions\SimpanBerkasKtp;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PendaftaranController
{
    private const KTP_SESI = 'daftar_ktp';

    public function form(Request $request): View
    {
        abort_unless(config('simbintal.pendaftaran_aktif'), 404);

        return view('auth.daftar', [
            'ktpTersimpan' => $this->ktpSementara($request) !== null,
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

        $kembali = fn (array $galat) => back()->withInput($request->except(['sandi', 'sandi_confirmation']))->withErrors($galat);
        $berkas = $request->file('ktp');
        $ktp = $this->ktpSementara($request);

        if ($berkas !== null && ! $berkas->isValid()) {
            return $kembali(['ktp' => 'Foto KTP gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB, lalu coba lagi.']);
        }

        if ($berkas !== null) {
            try {
                $baru = app(SimpanBerkasKtp::class)->jalankan((string) $berkas->get(), SimpanBerkasKtp::FOLDER_SEMENTARA);
            } catch (DomainException $e) {
                return $kembali(['ktp' => $e->getMessage()]);
            }

            if ($ktp !== null) {
                Storage::disk('private')->delete($ktp);
            }

            $ktp = $baru;
            $request->session()->put(self::KTP_SESI, $ktp);
        }

        if ($ktp === null) {
            return $kembali(['ktp' => 'Foto KTP-el wajib diunggah.']);
        }

        try {
            $user = app(DaftarPemohon::class)->jalankanDenganKtpSementara($request->only(['nik', 'kk', 'nama', 'email', 'no_ponsel', 'desa_kelurahan_id', 'program', 'sandi', 'sandi_confirmation', 'setuju']), $ktp);
        } catch (ValidationException $e) {
            return $kembali($e->errors());
        } catch (DomainException $e) {
            return $kembali([str_contains($e->getMessage(), 'KTP') ? 'ktp' : 'umum' => $e->getMessage()]);
        }

        $request->session()->forget(self::KTP_SESI);
        app(KelolaOtp::class)->kirim($user);
        $request->session()->regenerate();
        $request->session()->put('otp_pengguna', $user->ulid);

        return redirect()->route('verifikasi')->with('status', 'Akun dibuat. Kami mengirim kode verifikasi ke surel Anda.');
    }

    private function ktpSementara(Request $request): ?string
    {
        $path = $request->session()->get(self::KTP_SESI);

        return is_string($path) && Storage::disk('private')->exists($path) ? $path : null;
    }
}
