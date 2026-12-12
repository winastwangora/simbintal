<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\DB;

/** MD-03: kuota per desa/kelurahan per program per tahun anggaran. */
class AturKuota
{
    public function jalankan(int $desaId, int $tahunId, ProgramInsentif $program, ?int $jumlah): Kuota
    {
        if (! DesaKelurahan::whereKey($desaId)->exists() || ! TahunAnggaran::whereKey($tahunId)->exists()) {
            throw new DomainException('Desa/kelurahan atau tahun anggaran tidak ditemukan.');
        }

        TahunAnggaran::pastikanBisaDiatur($tahunId);

        if ($jumlah === null && $program !== ProgramInsentif::PemulasaranJenazah) {
            throw new DomainException("Kuota {$program->label()} wajib diisi; hanya Pemulasaran Jenazah yang boleh tanpa batas.");
        }

        if ($jumlah !== null && ($jumlah < 0 || $jumlah > 1000)) {
            throw new DomainException('Kuota harus antara 0 dan 1000.');
        }

        return DB::transaction(function () use ($desaId, $tahunId, $program, $jumlah) {
            $kuota = Kuota::where(['desa_kelurahan_id' => $desaId, 'tahun_anggaran_id' => $tahunId, 'program' => $program->value])
                ->lockForUpdate()->first();

            // Kuota tidak boleh diturunkan di bawah usulan yang sudah terpilih.
            if ($kuota !== null && $jumlah !== null && $jumlah < $kuota->terpilih) {
                throw new DomainException("Kuota tidak boleh kurang dari jumlah yang sudah terpilih ({$kuota->terpilih}).");
            }

            $sebelum = $kuota?->only(['jumlah']);

            $kuota ??= new Kuota(['desa_kelurahan_id' => $desaId, 'tahun_anggaran_id' => $tahunId, 'program' => $program]);
            $kuota->jumlah = $jumlah;
            $kuota->save();

            app(CatatAudit::class)->jalankan('pengaturan.kuota', $kuota, $sebelum, ['jumlah' => $jumlah, 'program' => $program->value]);

            return $kuota;
        });
    }
}
