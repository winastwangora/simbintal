<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** AUTH-03: aktivasi TOTP untuk peran yang wajib 2FA (rahasia yang sama dipakai panel /admin). */
class DuaFaktorController
{
    public function form(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->punyaDuaFaktor()) {
            return redirect()->route('app.beranda');
        }

        $provider = AppAuthentication::make();
        $rahasia = $request->session()->get('rahasia_totp') ?? $provider->generateSecret();
        $request->session()->put('rahasia_totp', $rahasia);

        return view('app.dua-faktor', [
            'rahasia' => $rahasia,
            'qr' => $provider->generateQrCodeDataUri($rahasia),
            'kodePemulihan' => $request->session()->pull('kode_pemulihan_baru'),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $rahasia = (string) $request->session()->get('rahasia_totp');
        $provider = AppAuthentication::make();
        $kode = preg_replace('/\s+/', '', (string) $request->input('kode')) ?? '';

        if ($rahasia === '' || ! $provider->verifyCode($kode, $rahasia)) {
            return back()->withErrors(['kode' => 'Kode tidak cocok. Periksa jam ponsel Anda dan coba lagi.']);
        }

        $provider->saveSecret($user, $rahasia);
        $pemulihan = $provider->generateRecoveryCodes();
        $provider->saveRecoveryCodes($user, $pemulihan);
        $request->session()->forget('rahasia_totp');
        app(CatatAudit::class)->jalankan('akun.dua_faktor_aktif', $user, null, null, $user->getKey());

        // Kode pemulihan hanya ditampilkan sekali, tersimpan terhash.
        return redirect()->route('app.beranda')->with('kode_pemulihan', $pemulihan)->with('status', 'Autentikasi dua faktor aktif.');
    }
}
