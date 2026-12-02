<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Notifications\UndanganAktivasi;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** AUTH-07, AUTH-12: akun petugas dibuat Pengelola Akun dan diaktifkan lewat tautan bertanda tangan. */
class BuatAkunPetugas
{
    /** @param  array{nama: string, email: string, no_ponsel?: string|null, peran: string, wilayah_id?: int|null}  $data */
    public function jalankan(array $data): User
    {
        $peran = $data['peran'];

        if (! array_key_exists($peran, PeranPetugas::WILAYAH)) {
            throw new DomainException('Peran bukan peran petugas.');
        }

        $v = Validator::make($data, [
            'nama' => 'required|string|max:255',
            'email' => 'required|email:rfc|max:255|unique:users,email',
            'no_ponsel' => 'nullable|regex:/^\+?\d{9,15}$/|unique:users,no_ponsel',
        ], [
            'email.unique' => 'Surel sudah terdaftar.',
            'no_ponsel.unique' => 'Nomor ponsel sudah terdaftar.',
            'no_ponsel.regex' => 'Nomor ponsel tidak valid.',
        ]);

        if ($v->fails()) {
            throw new DomainException((string) $v->errors()->first());
        }

        [$tipe, $wilayahId] = $this->cakupan($peran, $data['wilayah_id'] ?? null);

        $user = DB::transaction(function () use ($data, $peran, $tipe, $wilayahId) {
            $user = new User;
            $user->forceFill([
                'name' => trim($data['nama']),
                'email' => strtolower(trim($data['email'])),
                'no_ponsel' => $data['no_ponsel'] ?? null,
                // Kata sandi acak yang tak pernah diketahui siapa pun; pengguna menetapkannya saat aktivasi.
                'password' => Str::random(64),
                'status' => StatusAkun::MenungguAktivasi,
                'wilayah_type' => $tipe,
                'wilayah_id' => $wilayahId,
            ])->save();

            $user->assignRole($peran);

            app(CatatAudit::class)->jalankan('akun.buat', $user, null, [
                'email' => $user->email, 'peran' => $peran, 'wilayah_type' => $tipe, 'wilayah_id' => $wilayahId,
            ]);

            return $user;
        });

        $user->notify(new UndanganAktivasi);

        return $user;
    }

    /** @return array{0: string|null, 1: int|null} */
    public function cakupan(string $peran, ?int $wilayahId): array
    {
        $tipe = PeranPetugas::WILAYAH[$peran] ?? null;

        if ($tipe === null) {
            if ($wilayahId !== null) {
                throw new DomainException('Peran tingkat kabupaten tidak memiliki cakupan wilayah.');
            }

            return [null, null];
        }

        if ($wilayahId === null) {
            throw new DomainException('Cakupan wilayah wajib dipilih untuk peran ini.');
        }

        $ada = $tipe === PeranPetugas::KECAMATAN
            ? Kecamatan::whereKey($wilayahId)->where('aktif', true)->exists()
            : DesaKelurahan::whereKey($wilayahId)->where('aktif', true)->exists();

        if (! $ada) {
            throw new DomainException('Wilayah tidak ditemukan atau tidak aktif.');
        }

        return [$tipe, $wilayahId];
    }
}
