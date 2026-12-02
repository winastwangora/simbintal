<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Actions\KelolaOtp;
use App\Modules\Akun\Enums\StatusAkun;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class VerifikasiOtpController
{
    private function pengguna(Request $request): ?User
    {
        $ulid = $request->session()->get('otp_pengguna');

        return $ulid === null ? null : User::where('ulid', $ulid)->where('status', StatusAkun::MenungguOtp->value)->first();
    }

    public function form(Request $request): View|RedirectResponse
    {
        $user = $this->pengguna($request);

        if ($user === null) {
            return redirect()->route('masuk');
        }

        return view('auth.verifikasi', ['surel' => $this->samarkan($user->email), 'tunggu' => app(KelolaOtp::class)->tungguKirimUlang($user)]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $user = $this->pengguna($request);

        if ($user === null) {
            return redirect()->route('masuk');
        }

        $kunci = 'otp:'.$user->ulid.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 10)) {
            return back()->withErrors(['kode' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.']);
        }
        RateLimiter::hit($kunci, 600);

        try {
            app(KelolaOtp::class)->verifikasi($user, (string) $request->input('kode'));
        } catch (DomainException $e) {
            return back()->withErrors(['kode' => $e->getMessage()]);
        }

        RateLimiter::clear($kunci);
        $request->session()->forget('otp_pengguna');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('app.beranda')->with('status', 'Kontak terverifikasi. Operator desa/kelurahan Anda akan memeriksa akun Anda. Sementara itu Anda dapat menyiapkan draf usulan.');
    }

    public function kirimUlang(Request $request): RedirectResponse
    {
        $user = $this->pengguna($request);

        if ($user === null) {
            return redirect()->route('masuk');
        }

        try {
            app(KelolaOtp::class)->kirimUlang($user);
        } catch (DomainException $e) {
            return back()->withErrors(['kirim_ulang' => $e->getMessage()]);
        }

        return back()->with('status', 'Kode baru telah dikirim ke surel Anda.');
    }

    private function samarkan(string $surel): string
    {
        [$nama, $domain] = array_pad(explode('@', $surel, 2), 2, '');

        return mb_substr($nama, 0, 2).str_repeat('*', max(1, mb_strlen($nama) - 2)).'@'.$domain;
    }
}
