<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Actions\AjukanUlangAkun;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\VerifikasiAkun;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PerbaikiAkunController
{
    public function form(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->status !== StatusAkun::PerluPerbaikan) {
            return redirect()->route('app.beranda');
        }

        return view('app.akun.perbaiki', [
            'user' => $user,
            'catatan' => VerifikasiAkun::where('user_id', $user->id)->where('keputusan', 'perlu_perbaikan')->latest('id')->value('catatan'),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $berkas = $request->file('ktp');

        if ($berkas !== null && ! $berkas->isValid()) {
            return back()->withErrors(['ktp' => 'Foto KTP gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB.']);
        }

        try {
            app(AjukanUlangAkun::class)->jalankan($user, ['nama' => $request->input('nama')], $berkas?->get());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors([str_contains($e->getMessage(), 'KTP') ? 'ktp' : 'nama' => $e->getMessage()]);
        }

        return redirect()->route('app.beranda')->with('status', 'Perbaikan terkirim. Operator desa/kelurahan akan memeriksa ulang akun Anda.');
    }
}
