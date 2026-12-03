<?php

namespace App\Modules\Laporan\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Laporan\Jobs\BuatEksporLaporan;
use App\Modules\Laporan\Models\EksporLaporan;
use App\Modules\Laporan\Support\PenulisEkspor;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;

/** US-12.4: ekspor XLSX/CSV; sampai 5.000 baris langsung dibuat, selebihnya lewat antrean. */
class MintaEksporLaporan
{
    public function jalankan(User $user, TahunAnggaran $tahun, ?ProgramInsentif $program, string $format): EksporLaporan
    {
        if (! $user->hasRole('admin_kesra') || ! $user->can('ekspor-data')) {
            throw new AuthorizationException('Anda tidak berwenang mengekspor data.');
        }

        if (! in_array($format, ['xlsx', 'csv'], true)) {
            throw new DomainException('Format ekspor harus XLSX atau CSV.');
        }

        $e = EksporLaporan::create(['user_id' => $user->getKey(), 'tahun_anggaran_id' => $tahun->id, 'program' => $program?->value, 'format' => $format, 'status' => 'menunggu']);
        app(CatatAudit::class)->jalankan('laporan.ekspor', $e, null, ['format' => $format, 'program' => $program?->value, 'tahun' => $tahun->tahun], $user->getKey());

        if (PenulisEkspor::jumlah($e) > (int) config('simbintal.ekspor_ambang_antrean', 5000)) {
            BuatEksporLaporan::dispatch($e->id);

            return $e;
        }

        app(PenulisEkspor::class)->tulis($e);

        return $e->fresh() ?? $e;
    }
}
