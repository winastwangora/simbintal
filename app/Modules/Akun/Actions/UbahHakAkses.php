<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Actions\CatatAudit;
use DomainException;

/** AUTH-10: hak akses tambahan R6; pengguna tidak boleh mengubah hak aksesnya sendiri. */
class UbahHakAkses
{
    /** @param  list<string>  $izin */
    public function jalankan(User $pelaku, User $target, array $izin): User
    {
        if ($pelaku->is($target)) {
            throw new DomainException('Anda tidak dapat mengubah hak akses sendiri.');
        }

        if (! $pelaku->can('updatePermissions', $target)) {
            throw new DomainException('Anda tidak berwenang mengubah hak akses.');
        }

        $tidakSah = array_diff($izin, PeranPetugas::HAK_TAMBAHAN);

        if ($tidakSah !== []) {
            throw new DomainException('Hak akses tidak dikenal: '.implode(', ', $tidakSah));
        }

        $sebelum = $target->getDirectPermissions()->pluck('name')->sort()->values()->all();
        $target->syncPermissions($izin);

        app(CatatAudit::class)->jalankan('akun.ubah_hak', $target, ['izin_langsung' => $sebelum], ['izin_langsung' => $izin], $pelaku->id);

        return $target;
    }
}
