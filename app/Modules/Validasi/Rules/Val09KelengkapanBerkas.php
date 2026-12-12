<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Models\Berkas;
use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;

/** VAL-09 (BPMN 02.10, UI galat VAL-09): kelima berkas wajib sudah diunggah. */
class Val09KelengkapanBerkas implements AturanValidasi
{
    public function kode(): string
    {
        return 'VAL-09';
    }

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return true;
    }

    public function periksa(KonteksValidasi $k): HasilAturan
    {
        $ada = $k->usulan->relationLoaded('berkas')
            ? $k->usulan->berkas->map(fn (Berkas $b) => $b->jenis->value)->all()
            : $k->usulan->berkas()->pluck('jenis')->map(fn ($j) => $j instanceof JenisBerkas ? $j->value : (string) $j)->all();
        $kurang = collect(JenisBerkas::cases())->reject(fn (JenisBerkas $j) => in_array($j->value, $ada, true))->map(fn (JenisBerkas $j) => $j->label());

        return $kurang->isEmpty()
            ? HasilAturan::lolos()
            : HasilAturan::gagal('VAL-09: berkas '.$kurang->implode(', ').' belum diunggah. Unggah foto atau PDF.');
    }
}
