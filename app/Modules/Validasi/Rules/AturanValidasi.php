<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;

interface AturanValidasi
{
    /** Kode aturan, mis. 'VAL-01'. */
    public function kode(): string;

    public function berlakuUntuk(ProgramInsentif $program): bool;

    public function periksa(KonteksValidasi $k): HasilAturan;
}
