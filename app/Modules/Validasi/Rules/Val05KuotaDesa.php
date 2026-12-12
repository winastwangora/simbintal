<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kuota;

/**
 * VAL-05: pada tahap input hanya menandai bila kuota desa sudah penuh atau belum ditetapkan (sama dengan syarat
 * PilihUsulanDesa); penegakan ada di PilihUsulanDesa (E8).
 */
class Val05KuotaDesa implements AturanValidasi
{
    public function kode(): string
    {
        return 'VAL-05';
    }

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return true;
    }

    public function periksa(KonteksValidasi $k): HasilAturan
    {
        $kuota = Kuota::where('desa_kelurahan_id', $k->usulan->desa_kelurahan_id)
            ->where('tahun_anggaran_id', $k->usulan->tahun_anggaran_id)
            ->where('program', $k->usulan->program->value)
            ->first();

        if ($kuota === null) {
            return HasilAturan::gagal('VAL-05: kuota desa/kelurahan untuk program ini belum ditetapkan; operator desa belum dapat memilih usulan sampai Admin Kesra menetapkannya.');
        }

        if ($kuota->jumlah === null) {
            return HasilAturan::lolos('Kuota desa/kelurahan tidak dibatasi.');
        }

        return $kuota->terpilih >= $kuota->jumlah && ! $k->usulan->terpilih_desa
            ? HasilAturan::gagal('VAL-05: kuota desa/kelurahan untuk program ini sudah terpenuhi.')
            : HasilAturan::lolos();
    }
}
