<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use DomainException;

/** PRD 8: penolakan final oleh verifikator jenjang, catatan wajib. Otorisasi di pemanggil. */
class TolakUsulan
{
    public function jalankan(Usulan $usulan, User $aktor, string $catatan): Usulan
    {
        if (trim($catatan) === '') {
            throw new DomainException('Catatan penolakan wajib diisi.');
        }

        return app(UbahStatusUsulan::class)->jalankan($usulan, StatusUsulan::Ditolak, $aktor, trim($catatan));
    }
}
