<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KatalogAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;

/** VAL-06 (Perbup 30/2020): Guru Ngaji aktif mengajar paling kurang N tahun dengan paling sedikit M murid; N dan M dari parameter. */
class Val06SyaratGuruNgaji implements AturanValidasi
{
    public function kode(): string
    {
        return 'VAL-06';
    }

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return $program === ProgramInsentif::GuruNgaji;
    }

    public function periksa(KonteksValidasi $k): HasilAturan
    {
        $lamaMin = $this->batas($k, 'lama_mengajar_min');
        $muridMin = $this->batas($k, 'murid_min');
        $data = $k->usulan->data_program ?? [];
        $lama = $data['lama_mengajar_tahun'] ?? null;
        $murid = $data['jumlah_murid'] ?? null;

        if (! is_numeric($lama) || ! is_numeric($murid) || (int) $lama < $lamaMin || (int) $murid < $muridMin) {
            return HasilAturan::gagal("VAL-06: lama mengajar paling kurang {$lamaMin} tahun dan murid paling sedikit {$muridMin} (Perbup 30/2020).");
        }

        return HasilAturan::lolos();
    }

    private function batas(KonteksValidasi $k, string $nama): int
    {
        $nilai = $k->parameter->nilai[$nama] ?? null;

        return is_numeric($nilai) ? (int) $nilai : (int) (KatalogAturan::nilaiBawaan($this->kode())[$nama] ?? 0);
    }
}
