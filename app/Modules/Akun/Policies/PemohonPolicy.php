<?php

namespace App\Modules\Akun\Policies;

use App\Models\User;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Support\PeranPetugas;

/**
 * Kewenangan atas data pemohon. Pengambilan data sudah dibatasi WilayahScope (di luar cakupan = 404);
 * Policy menambah pemeriksaan kedua sehingga kebocoran scope tidak langsung menjadi kebocoran data.
 */
class PemohonPolicy
{
    private function diDesaSaya(User $user, Pemohon $pemohon): bool
    {
        return $user->wilayah_type === PeranPetugas::DESA && $user->wilayah_id === $pemohon->desa_kelurahan_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('verifikasi-akun-pemohon');
    }

    public function view(User $user, Pemohon $pemohon): bool
    {
        return $user->getKey() === $pemohon->user_id
            || ($user->can('verifikasi-akun-pemohon') && $this->diDesaSaya($user, $pemohon));
    }

    /** US-5.4: operator desa/kelurahan domisili pemohon. */
    public function verifikasi(User $user, Pemohon $pemohon): bool
    {
        return $user->can('verifikasi-akun-pemohon') && $this->diDesaSaya($user, $pemohon);
    }

    /** Foto KTP: pemilik, atau operator desa yang berwenang memverifikasi. */
    public function lihatBerkas(User $user, Pemohon $pemohon): bool
    {
        return $this->view($user, $pemohon);
    }
}
