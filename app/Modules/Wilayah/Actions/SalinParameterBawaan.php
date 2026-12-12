<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Validasi\Support\KatalogAturan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\ParameterAturan;

/** Membuat parameter bawaan untuk kode yang belum diatur; yang sudah diatur Admin tidak ditimpa. */
class SalinParameterBawaan
{
    /** @return int jumlah parameter baru */
    public function jalankan(int $tahunId, ProgramInsentif $program): int
    {
        $ada = ParameterAturan::where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->pluck('kode_aturan')->all();
        $baru = 0;

        foreach (KatalogAturan::kode() as $kode) {
            if (in_array($kode, $ada, true)) {
                continue;
            }

            app(AturParameterAturan::class)->jalankan($tahunId, $program, $kode, KatalogAturan::tindakanBawaan($kode, $program), KatalogAturan::nilaiBawaan($kode));
            $baru++;
        }

        return $baru;
    }
}
