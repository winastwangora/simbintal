<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Audit\Actions\CatatAudit;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * AUTH-08: akun tidak dihapus, hanya dinonaktifkan; sesi dan token dicabut. Penonaktifan oleh petugas wajib alasan
 * (rancangan: nonaktifkan(alasan)) yang dicatat di audit.
 */
class NonaktifkanAkun
{
    public function jalankan(User $user, ?User $pelaku = null, ?string $alasan = null): User
    {
        if ($pelaku !== null && $pelaku->is($user)) {
            throw new DomainException('Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $alasan = $alasan === null ? null : trim($alasan);

        if ($pelaku !== null && ($alasan === null || mb_strlen($alasan) < 5 || mb_strlen($alasan) > 500)) {
            throw new DomainException('Alasan penonaktifan wajib diisi (5 sampai 500 karakter).');
        }

        if ($user->status === StatusAkun::Nonaktif) {
            return $user;
        }

        return DB::transaction(function () use ($user, $pelaku, $alasan) {
            // Jangan sampai tidak ada Admin Kesra aktif yang tersisa.
            if ($user->hasRole('admin_kesra') && $this->adminAktifLain($user) === 0) {
                throw new DomainException('Tidak dapat menonaktifkan Admin Kesra aktif terakhir.');
            }

            $sebelum = $user->status;
            $user->forceFill(['status' => StatusAkun::Nonaktif])->save();
            app(CabutSesi::class)->jalankan($user);

            app(CatatAudit::class)->jalankan('akun.nonaktifkan', $user, ['status' => $sebelum->value], array_filter(['status' => 'nonaktif', 'alasan' => $alasan]), $pelaku?->id);

            return $user;
        });
    }

    /** Aktifkan kembali akun petugas yang pernah aktif (bukan yang belum diaktivasi). */
    public function aktifkanKembali(User $user, ?User $pelaku = null): User
    {
        if ($user->status !== StatusAkun::Nonaktif) {
            throw new DomainException('Hanya akun nonaktif yang dapat diaktifkan kembali.');
        }

        $user->forceFill(['status' => $user->email_verified_at !== null ? StatusAkun::Aktif : StatusAkun::MenungguAktivasi])->save();
        app(CatatAudit::class)->jalankan('akun.aktifkan_kembali', $user, ['status' => 'nonaktif'], ['status' => $user->status->value], $pelaku?->id);

        return $user;
    }

    private function adminAktifLain(User $kecuali): int
    {
        return User::role('admin_kesra')->where('status', StatusAkun::Aktif->value)->whereKeyNot($kecuali->getKey())->count();
    }
}
