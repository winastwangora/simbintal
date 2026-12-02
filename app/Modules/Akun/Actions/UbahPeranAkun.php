<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Actions\CatatAudit;
use DomainException;
use Illuminate\Support\Facades\DB;

/** AUTH-08: mengubah peran memutus sesi lama; cakupan wilayah disesuaikan dengan peran baru. */
class UbahPeranAkun
{
    public function jalankan(User $user, string $peranBaru, ?int $wilayahId, ?User $pelaku = null): User
    {
        if ($pelaku !== null && $pelaku->is($user)) {
            throw new DomainException('Anda tidak dapat mengubah peran akun sendiri.');
        }

        if (! array_key_exists($peranBaru, PeranPetugas::WILAYAH) || $user->hasRole('pemohon')) {
            throw new DomainException('Peran tidak dapat diubah ke atau dari peran tersebut.');
        }

        [$tipe, $wilayah] = app(BuatAkunPetugas::class)->cakupan($peranBaru, $wilayahId);

        return DB::transaction(function () use ($user, $peranBaru, $tipe, $wilayah, $pelaku) {
            $lama = $user->getRoleNames()->all();

            if (in_array('admin_kesra', $lama, true) && $peranBaru !== 'admin_kesra'
                && User::role('admin_kesra')->where('status', 'aktif')->whereKeyNot($user->getKey())->count() === 0) {
                throw new DomainException('Tidak dapat mengubah peran Admin Kesra aktif terakhir.');
            }

            $user->syncRoles([$peranBaru]);
            $user->forceFill(['wilayah_type' => $tipe, 'wilayah_id' => $wilayah])->save();
            app(CabutSesi::class)->jalankan($user);

            app(CatatAudit::class)->jalankan('akun.ubah_peran', $user, ['peran' => $lama], ['peran' => [$peranBaru], 'wilayah_type' => $tipe, 'wilayah_id' => $wilayah], $pelaku?->id);

            return $user;
        });
    }
}
