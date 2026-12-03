<?php

namespace App\Modules\Validasi\Support;

use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\TahapValidasi;
use App\Modules\Wilayah\Models\ParameterAturan;

/** Bahan bagi aturan: usulan, pemohon (tanpa cakupan wilayah, karena mesin dijalankan sistem), tahap, parameter. */
final readonly class KonteksValidasi
{
    public function __construct(
        public Usulan $usulan,
        public Pemohon $pemohon,
        public TahapValidasi $tahap,
        public ParameterAturan $parameter,
    ) {}
}
