<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Modules\Akun\Actions\AturUlangSandi;
use App\Modules\Akun\Actions\MintaAturUlangSandi;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** AUTH-05: lupa kata sandi. Jawaban permintaan selalu sama untuk surel apa pun. */
class LupaSandiController
{
    public function form(): View
    {
        return view('auth.lupa-sandi');
    }

    public function kirim(Request $request): RedirectResponse
    {
        $surel = strtolower(trim((string) $request->input('email')));
        $kunci = 'lupa-sandi:'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return back()->withInput(['email' => $surel])->withErrors(['email' => 'Terlalu banyak permintaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.']);
        }

        RateLimiter::hit($kunci, 3600);

        if (filter_var($surel, FILTER_VALIDATE_EMAIL) === false) {
            return back()->withInput(['email' => $surel])->withErrors(['email' => 'Isi surel dengan format yang benar.']);
        }

        app(MintaAturUlangSandi::class)->jalankan($surel);

        return redirect()->route('masuk')->with('status', MintaAturUlangSandi::PESAN);
    }

    public function formAtur(Request $request, string $token): View
    {
        return view('auth.atur-ulang-sandi', ['token' => $token, 'surel' => (string) $request->query('email')]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $surel = strtolower(trim((string) $request->input('email')));
        $kunci = 'atur-ulang:'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 10)) {
            return back()->withErrors(['sandi' => 'Terlalu banyak percobaan. Coba lagi nanti.']);
        }

        RateLimiter::hit($kunci, 3600);

        try {
            app(AturUlangSandi::class)->jalankan($surel, (string) $request->input('token'), (string) $request->input('sandi'), (string) $request->input('sandi_confirmation'));
        } catch (DomainException $e) {
            return back()->withErrors(['sandi' => $e->getMessage()]);
        }

        return redirect()->route('masuk')->with('status', 'Kata sandi diperbarui. Silakan masuk dengan kata sandi baru.');
    }
}
