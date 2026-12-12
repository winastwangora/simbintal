<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;

/** VAL-01: 16 digit dan awalan 3603 (Kabupaten Tangerang). Kecamatan pada NIK tidak dicocokkan (feedback QA No. 2). */
class Val01FormatNik implements AturanValidasi
{
    public function kode(): string
    {
        return 'VAL-01';
    }

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return true;
    }

    public function periksa(KonteksValidasi $k): HasilAturan
    {
        $nik = $k->pemohon->nik;

        if (preg_match('/^\d{16}$/', $nik) !== 1) {
            return HasilAturan::gagal('VAL-01: NIK harus 16 digit angka.');
        }

        if (! str_starts_with($nik, '3603')) {
            return HasilAturan::gagal('VAL-01: NIK harus berawalan 3603 (Kabupaten Tangerang).');
        }

        return HasilAturan::lolos();
    }
}
