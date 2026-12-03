<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;

/** VAL-04: kartu keluarga yang sama tidak boleh dipakai usulan lain pada program dan tahun anggaran yang sama. */
class Val04KkGanda implements AturanValidasi
{
    public function kode(): string
    {
        return 'VAL-04';
    }

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return true;
    }

    public function periksa(KonteksValidasi $k): HasilAturan
    {
        $hmac = $k->pemohon->kk_hmac;

        if ($hmac === null || $hmac === '') {
            return HasilAturan::perluManusia('VAL-04: nomor Kartu Keluarga belum diisi; petugas perlu memeriksa.');
        }

        $pemohonLain = Pemohon::withoutGlobalScopes()->where('kk_hmac', $hmac)->where('id', '!=', $k->pemohon->id)->pluck('id');

        $ada = $pemohonLain->isNotEmpty() && Usulan::withoutGlobalScopes()
            ->whereIn('pemohon_id', $pemohonLain)
            ->where('program', $k->usulan->program->value)
            ->where('tahun_anggaran_id', $k->usulan->tahun_anggaran_id)
            ->where('id', '!=', $k->usulan->id)
            ->whereNotIn('status', [StatusUsulan::Draf->value, StatusUsulan::Ditolak->value])
            ->exists();

        return $ada
            ? HasilAturan::gagal('VAL-04: Kartu Keluarga ini sudah dipakai usulan lain pada program dan tahun anggaran yang sama.')
            : HasilAturan::lolos();
    }
}
