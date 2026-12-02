<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Actions\AktifkanAkun;
use App\Modules\Akun\Enums\StatusAkun;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AktivasiController
{
    public function form(User $user): View
    {
        abort_unless($user->status === StatusAkun::MenungguAktivasi, 410, 'Tautan aktivasi sudah dipakai atau tidak berlaku.');

        return view('auth.aktivasi', ['user' => $user]);
    }

    public function simpan(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->status === StatusAkun::MenungguAktivasi, 410, 'Tautan aktivasi sudah dipakai atau tidak berlaku.');

        try {
            app(AktifkanAkun::class)->jalankan($user, (string) $request->input('sandi'), (string) $request->input('sandi_confirmation'));
        } catch (DomainException $e) {
            return back()->withErrors(['sandi' => $e->getMessage()]);
        }

        return redirect('/masuk')->with('status', 'Akun aktif. Silakan masuk.');
    }
}
