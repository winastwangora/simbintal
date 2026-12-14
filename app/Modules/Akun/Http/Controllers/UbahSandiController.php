<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Actions\UbahSandi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UbahSandiController
{
    public function form(): View
    {
        return view('app.akun.sandi');
    }

    public function simpan(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            app(UbahSandi::class)->jalankan($user, (string) $request->input('sandi_lama'), (string) $request->input('sandi'), (string) $request->input('sandi_confirmation'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('app.akun.sandi')->with('status', 'Kata sandi diperbarui. Anda tetap masuk di perangkat ini; sesi di perangkat lain sudah keluar.');
    }
}
