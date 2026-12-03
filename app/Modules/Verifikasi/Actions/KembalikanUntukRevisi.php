<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Models\KeputusanVerifikasi;
use DomainException;
use Illuminate\Support\Facades\DB;

/** PRD 8: verifikator jenjang mengembalikan usulan untuk revisi; status asal disimpan agar bisa dilanjutkan. Otorisasi di pemanggil. */
class KembalikanUntukRevisi
{
    public function jalankan(Usulan $usulan, User $aktor, string $catatan): Usulan
    {
        if (trim($catatan) === '') {
            throw new DomainException('Catatan revisi wajib diisi.');
        }

        return DB::transaction(function () use ($usulan, $aktor, $catatan) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);
            $asal = $kunci->status;
            $kunci->forceFill(['kembali_ke_jenjang' => $asal->value])->save();
            // Putaran rekomendasi dimulai dari awal setelah usulan kembali.
            KeputusanVerifikasi::where('usulan_id', $kunci->id)->whereIn('jenjang', ['camat', 'mui_kecamatan'])->update(['berlaku' => false]);

            return app(UbahStatusUsulan::class)->jalankan($kunci, StatusUsulan::PerluRevisi, $aktor, trim($catatan));
        });
    }
}
