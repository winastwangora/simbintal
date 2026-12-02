<?php

namespace App\Modules\Usulan\Listeners;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Events\StatusUsulanBerubah;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Usulan\Notifications\StatusUsulanDiubah;

/** Audit dan pemberitahuan ke pemohon setiap status berubah (PRD 8, langkah 4). */
class CatatStatusUsulan
{
    public function handle(StatusUsulanBerubah $e): void
    {
        $usulan = Usulan::withoutGlobalScopes()->with('pengguna')->find($e->usulanId);

        if ($usulan === null) {
            return;
        }

        app(CatatAudit::class)->jalankan('usulan.status', $usulan, ['status' => $e->dari?->value], ['status' => $e->ke->value], $e->penggunaId);

        if ($e->dari !== null) {
            $usulan->pengguna->notify(new StatusUsulanDiubah($e->ke, $e->catatan));
        }
    }
}
