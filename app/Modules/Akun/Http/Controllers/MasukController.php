<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Actions\KelolaOtp;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Support\BatasMasuk;
use App\Modules\Audit\Actions\CatatAudit;
use DomainException;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** US-1.1, AUTH-03, AUTH-04: satu halaman masuk; 5 percobaan salah per menit memicu 429 selama 1 menit. */
class MasukController
{
    private const GALAT_UMUM = 'Surel atau kata sandi salah.';

    public function form(): View
    {
        return view('auth.masuk');
    }

    public function masuk(Request $request): RedirectResponse|Response
    {
        $surel = strtolower(trim((string) $request->input('email')));
        $kunci = 'masuk:'.$surel.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return $this->terlaluBanyak($kunci);
        }

        if (BatasMasuk::terkunci($surel)) {
            return $this->terkunci($surel);
        }

        $user = User::where('email', $surel)->first();
        $sandi = (string) $request->input('password');

        // Hash::check selalu dijalankan agar waktu respons tidak membedakan akun yang ada dan tidak ada.
        $cocok = Hash::check($sandi, $user instanceof User ? $user->password : Hash::make('tidak-ada-akun'));

        if (! $user instanceof User || ! $cocok) {
            $percobaan = RateLimiter::hit($kunci, 60);
            BatasMasuk::gagal($surel);
            app(CatatAudit::class)->jalankan('akun.masuk_gagal', null, null, ['email' => $surel]);

            return $percobaan >= 5
                ? $this->terlaluBanyak($kunci)
                : back()->withInput(['email' => $surel])->withErrors(['email' => self::GALAT_UMUM]);
        }

        // Kata sandi benar: pesan status boleh lebih rinci karena pemilik akun terbukti.
        if ($user->status === StatusAkun::MenungguOtp) {
            $request->session()->put('otp_pengguna', $user->ulid);
            try {
                app(KelolaOtp::class)->kirimUlang($user);
            } catch (DomainException) {
                // masih dalam jeda 60 detik: kode sebelumnya tetap berlaku
            }

            return redirect()->route('verifikasi')->with('status', 'Verifikasi kontak Anda terlebih dahulu.');
        }

        if (! $user->status->bolehMasuk()) {
            return back()->withInput(['email' => $surel])->withErrors(['email' => match ($user->status) {
                StatusAkun::Ditolak => 'Akun Anda ditolak oleh operator desa/kelurahan. Hubungi operator desa Anda.',
                StatusAkun::MenungguAktivasi => 'Akun Anda belum diaktivasi. Gunakan tautan aktivasi yang dikirim ke surel Anda.',
                default => 'Akun Anda tidak aktif. Hubungi Admin Kesra.',
            }]);
        }

        if ($user->punyaDuaFaktor()) {
            $request->session()->put('dua_faktor_pengguna', ['ulid' => $user->ulid, 'ingat' => $request->boolean('ingat')]);

            return redirect()->route('masuk.dua-faktor');
        }

        return $this->selesaikan($request, $user, $kunci, $request->boolean('ingat'));
    }

    public function formDuaFaktor(Request $request): View|RedirectResponse
    {
        return $request->session()->has('dua_faktor_pengguna') ? view('auth.dua-faktor') : redirect()->route('masuk');
    }

    public function duaFaktor(Request $request): RedirectResponse|Response
    {
        $tunda = $request->session()->get('dua_faktor_pengguna');
        $user = is_array($tunda) ? User::where('ulid', $tunda['ulid'])->first() : null;

        if ($user === null || ! $user->punyaDuaFaktor()) {
            return redirect()->route('masuk');
        }

        $kunci = 'dua-faktor:'.$user->ulid.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            return $this->terlaluBanyak($kunci);
        }

        if (BatasMasuk::terkunci($user->email)) {
            return $this->terkunci($user->email);
        }

        $provider = AppAuthentication::make()->recoverable();
        $kode = preg_replace('/\s+/', '', (string) $request->input('kode')) ?? '';
        $sah = ctype_digit($kode) && strlen($kode) === 6
            ? $provider->verifyCode($kode, $provider->getSecret($user), shouldPreventCodeReuse: true)
            : ($kode !== '' && $provider->verifyRecoveryCode($kode, $user));

        if (! $sah) {
            RateLimiter::hit($kunci, 60);
            BatasMasuk::gagal($user->email);
            app(CatatAudit::class)->jalankan('akun.dua_faktor_gagal', $user, null, null, $user->getKey());

            return back()->withErrors(['kode' => 'Kode salah atau sudah dipakai.']);
        }

        $request->session()->forget('dua_faktor_pengguna');

        return $this->selesaikan($request, $user, $kunci, (bool) ($tunda['ingat'] ?? false));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }

    private function selesaikan(Request $request, User $user, string $kunci, bool $ingat): RedirectResponse
    {
        RateLimiter::clear($kunci);
        BatasMasuk::bersihkan($user->email);
        Auth::login($user, $ingat);
        $request->session()->regenerate();

        return redirect()->intended(route('app.beranda'));
    }

    private function terkunci(string $surel): Response
    {
        $menit = BatasMasuk::sisaMenit($surel);

        return response()->view('auth.masuk', ['galatUmum' => "Akun dikunci sementara karena terlalu banyak percobaan masuk. Coba lagi dalam {$menit} menit, atau atur ulang kata sandi lewat Lupa kata sandi."], 429)
            ->header('Retry-After', (string) ($menit * 60));
    }

    private function terlaluBanyak(string $kunci): Response
    {
        $detik = RateLimiter::availableIn($kunci);

        return response()->view('auth.masuk', ['galatUmum' => "Terlalu banyak percobaan. Coba lagi dalam {$detik} detik."], 429)->header('Retry-After', (string) $detik);
    }
}
