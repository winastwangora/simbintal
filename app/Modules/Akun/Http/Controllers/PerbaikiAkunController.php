<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Actions\AjukanUlangAkun;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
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

        if (! in_array($user->status, [StatusAkun::MenungguVerifikasi, StatusAkun::PerluPerbaikan], true)) {
            return redirect()->route('app.beranda');
        }

        $perbaikan = $user->status === StatusAkun::PerluPerbaikan;

        return view('app.akun.perbaiki', [
            'user' => $user,
            'pemohon' => Pemohon::withoutGlobalScopes()->where('user_id', $user->id)->firstOrFail(),
            'perbaikan' => $perbaikan,
            'catatan' => $perbaikan ? VerifikasiAkun::where('user_id', $user->id)->where('keputusan', 'perlu_perbaikan')->latest('id')->value('catatan') : null,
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

        $perbaikan = $user->status === StatusAkun::PerluPerbaikan;

        try {
            app(AjukanUlangAkun::class)->jalankan($user, $request->only(['nama', 'nik', 'kk']), $berkas?->get());
        } catch (DomainException $e) {
            $pesan = $e->getMessage();
            $kolom = match (true) {
                str_contains($pesan, 'KTP') => 'ktp',
                str_contains($pesan, 'Nomor KK') => 'kk',
                str_contains($pesan, 'NIK') => 'nik',
                default => 'nama',
            };

            return back()->withInput($request->except('ktp'))->withErrors([$kolom => $pesan]);
        }

        return redirect()->route('app.beranda')->with('status', $perbaikan
            ? 'Perbaikan terkirim. Operator desa/kelurahan akan memeriksa ulang akun Anda.'
            : 'Data akun diperbarui.');
    }
}
