<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use DomainException;
use Illuminate\Support\Facades\Validator;

/** Mengubah identitas kontak akun petugas (bukan peran, status, atau hak akses). */
class UbahDataAkun
{
    /** @param  array{nama: string, email: string, no_ponsel?: string|null}  $data */
    public function jalankan(User $user, array $data, ?User $pelaku = null): User
    {
        $v = Validator::make($data, [
            'nama' => 'required|string|max:255',
            'email' => 'required|email:rfc|max:255|unique:users,email,'.$user->getKey(),
            'no_ponsel' => 'nullable|regex:/^\+?\d{9,15}$/|unique:users,no_ponsel,'.$user->getKey(),
        ], [
            'email.unique' => 'Surel sudah terdaftar.',
            'no_ponsel.unique' => 'Nomor ponsel sudah terdaftar.',
            'no_ponsel.regex' => 'Nomor ponsel tidak valid.',
        ]);

        if ($v->fails()) {
            throw new DomainException((string) $v->errors()->first());
        }

        $atribut = ['name' => trim($data['nama']), 'email' => strtolower(trim($data['email'])), 'no_ponsel' => $data['no_ponsel'] ?? null];
        $sebelum = $user->only(array_keys($atribut));

        $user->forceFill($atribut)->save();

        app(CatatAudit::class)->jalankan('akun.ubah_data', $user, $sebelum, $atribut, $pelaku?->getKey());

        return $user;
    }
}
