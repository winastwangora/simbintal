<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Notifikasi\Support\Pemberitahuan;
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

        $hasil = DB::transaction(function () use ($user, $peranBaru, $tipe, $wilayah, $pelaku) {
            $lama = $user->getRoleNames()->all();

            if (in_array('admin_kesra', $lama, true) && $peranBaru !== 'admin_kesra'
                && User::role('admin_kesra')->where('status', 'aktif')->whereKeyNot($user->getKey())->count() === 0) {
                throw new DomainException('Tidak dapat mengubah peran Admin Kesra aktif terakhir.');
            }

            $izinLama = $user->getDirectPermissions()->pluck('name')->sort()->values()->all();
            $user->syncRoles([$peranBaru]);

            if ($peranBaru !== 'admin_kesra') {
                $user->syncPermissions([]);
            }

            $user->forceFill(['wilayah_type' => $tipe, 'wilayah_id' => $wilayah])->save();
            app(CabutSesi::class)->jalankan($user);

            app(CatatAudit::class)->jalankan(
                'akun.ubah_peran',
                $user,
                ['peran' => $lama, 'izin_langsung' => $izinLama],
                ['peran' => [$peranBaru], 'wilayah_type' => $tipe, 'wilayah_id' => $wilayah, 'izin_langsung' => $user->getDirectPermissions()->pluck('name')->sort()->values()->all()],
                $pelaku?->id,
            );

            return $user;
        });

        Pemberitahuan::kirim([$hasil], 'Peran Anda diubah', 'Peran Anda sekarang '.PeranPetugas::label($peranBaru).'. Sesi lama ditutup; menu mengikuti peran baru.', '/app');

        return $hasil;
    }
}
