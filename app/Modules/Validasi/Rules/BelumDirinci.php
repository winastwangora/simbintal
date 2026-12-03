<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;

/**
 * VAL-06 dan VAL-09 tidak dirinci di PRD. Tidak berlaku untuk program apa pun sampai ketentuan PSRD dipastikan;
 * kode tetap terdaftar agar parameternya dapat diatur dan kelasnya diganti tanpa mengubah mesin.
 */
class BelumDirinci implements AturanValidasi
{
    public function __construct(private readonly string $kode) {}

    public function kode(): string
    {
        return $this->kode;
    }

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return false;
    }

    public function periksa(KonteksValidasi $k): HasilAturan
    {
        return HasilAturan::lolos();
    }
}
