<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;

/** MD-03 (O-06): nominal insentif per program per tahun anggaran, dalam rupiah. */
class AturNominal
{
    public function jalankan(int $tahunId, ProgramInsentif $program, int $nominal): NominalInsentif
    {
        if (! TahunAnggaran::whereKey($tahunId)->exists()) {
            throw new DomainException('Tahun anggaran tidak ditemukan.');
        }

        if ($nominal <= 0 || $nominal > 100_000_000) {
            throw new DomainException('Nominal harus lebih dari 0 dan tidak lebih dari Rp100.000.000.');
        }

        $baris = NominalInsentif::firstOrNew(['tahun_anggaran_id' => $tahunId, 'program' => $program->value]);
        $sebelum = $baris->exists ? ['nominal' => $baris->nominal] : null;

        $baris->nominal = $nominal;
        $baris->save();

        app(CatatAudit::class)->jalankan('pengaturan.nominal', $baris, $sebelum, ['nominal' => $nominal, 'program' => $program->value]);

        return $baris;
    }
}
