<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use Illuminate\Support\Facades\DB;

/**
 * VAL-02 (NIK ganda pada program yang sama) dan VAL-03 (NIK merangkap program lain) dalam satu tahun anggaran.
 * Penegak akhirnya indeks unik usulan_nik_unik; aturan ini memberi pesan lebih awal.
 */
abstract class Val02NikGanda implements AturanValidasi
{
    abstract protected function programSama(): bool;

    abstract protected function pesan(): string;

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return true;
    }

    public function periksa(KonteksValidasi $k): HasilAturan
    {
        $lain = DB::table('usulan_nik_unik as n')
            ->join('usulan as u', 'u.id', '=', 'n.usulan_id')
            ->where('n.nik_hmac', $k->pemohon->nik_hmac)
            ->where('n.tahun_anggaran_id', $k->usulan->tahun_anggaran_id)
            ->where('n.usulan_id', '!=', $k->usulan->id)
            ->where('u.program', $this->programSama() ? '=' : '!=', $k->usulan->program->value)
            ->exists();

        return $lain ? HasilAturan::gagal($this->pesan()) : HasilAturan::lolos();
    }
}
