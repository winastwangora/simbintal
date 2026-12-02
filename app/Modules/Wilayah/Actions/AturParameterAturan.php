<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Validasi\Support\KatalogAturan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TindakanAturan;
use App\Modules\Wilayah\Models\ParameterAturan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;

/** MD-04, VAL-P1: nilai dan tindakan tiap aturan validasi per program per tahun anggaran, tanpa ubah kode. */
class AturParameterAturan
{
    /** @param  array<string, mixed>|null  $nilai */
    public function jalankan(int $tahunId, ProgramInsentif $program, string $kode, TindakanAturan $tindakan, ?array $nilai = null): ParameterAturan
    {
        if (! TahunAnggaran::whereKey($tahunId)->exists()) {
            throw new DomainException('Tahun anggaran tidak ditemukan.');
        }

        if (! KatalogAturan::ada($kode)) {
            throw new DomainException("Kode aturan {$kode} tidak dikenal.");
        }

        if ($nilai !== null) {
            $this->periksaNilai($nilai);
        }

        $p = ParameterAturan::firstOrNew(['tahun_anggaran_id' => $tahunId, 'program' => $program->value, 'kode_aturan' => $kode]);
        $sebelum = $p->exists ? ['tindakan' => $p->tindakan->value, 'nilai' => $p->nilai] : null;

        $p->tindakan = $tindakan;
        $p->nilai = $nilai;
        $p->save();

        app(CatatAudit::class)->jalankan('pengaturan.parameter_aturan', $p, $sebelum, [
            'kode_aturan' => $kode, 'program' => $program->value, 'tindakan' => $tindakan->value, 'nilai' => $nilai,
        ]);

        return $p;
    }

    /** @param  array<mixed>  $nilai */
    private function periksaNilai(array $nilai): void
    {
        foreach ($nilai as $kunci => $isi) {
            if (! is_string($kunci) || $kunci === '') {
                throw new DomainException('Nilai parameter harus berupa pasangan nama dan isi.');
            }

            if (! is_scalar($isi) && $isi !== null) {
                throw new DomainException("Nilai parameter '{$kunci}' harus berupa angka, teks, atau ya/tidak.");
            }
        }
    }
}
