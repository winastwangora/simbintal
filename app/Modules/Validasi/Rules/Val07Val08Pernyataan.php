<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Models\Pernyataan;
use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;

/**
 * VAL-07 (bukan Ketua RT/RW, Pemulasaran Jenazah) dan VAL-08 (tidak menerima bantuan sejenis): pernyataan elektronik
 * harus tercatat; bila ada, verifikator tetap memeriksa kebenarannya (perlu_manusia, BPMN 05.3).
 */
class Val07Val08Pernyataan implements AturanValidasi
{
    public function __construct(private readonly string $kode, private readonly JenisPernyataan $jenis) {}

    public function kode(): string
    {
        return $this->kode;
    }

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return $this->jenis->berlakuUntuk($program);
    }

    public function periksa(KonteksValidasi $k): HasilAturan
    {
        $ada = $k->usulan->relationLoaded('pernyataan')
            ? $k->usulan->pernyataan->contains(fn (Pernyataan $p) => $p->jenis === $this->jenis && $p->versi_teks === JenisPernyataan::VERSI)
            : $k->usulan->pernyataan()->where('jenis', $this->jenis->value)->where('versi_teks', JenisPernyataan::VERSI)->exists();

        return $ada
            ? HasilAturan::perluManusia("{$this->kode}: {$this->jenis->judul()} tercatat; verifikator memeriksa.")
            : HasilAturan::gagal("{$this->kode}: {$this->jenis->judul()} belum disetujui pemohon.");
    }
}
