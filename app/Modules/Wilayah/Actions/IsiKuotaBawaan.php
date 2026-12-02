<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;

/** Mengisi kuota bawaan (Guru Ngaji 12; Pemulasaran tanpa batas) untuk desa/kelurahan aktif yang belum punya kuota. */
class IsiKuotaBawaan
{
    /** @return int jumlah kuota baru yang dibuat; yang sudah ada tidak diubah */
    public function jalankan(int $tahunId, ProgramInsentif $program): int
    {
        if (! TahunAnggaran::whereKey($tahunId)->exists()) {
            throw new DomainException('Tahun anggaran tidak ditemukan.');
        }

        $sudah = Kuota::where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->pluck('desa_kelurahan_id')->all();
        $baru = 0;
        $waktu = now();

        DesaKelurahan::where('aktif', true)->whereNotIn('id', $sudah)->orderBy('id')->chunkById(200, function ($desa) use ($tahunId, $program, $waktu, &$baru) {
            $baris = $desa->map(fn (DesaKelurahan $d) => [
                'desa_kelurahan_id' => $d->id,
                'tahun_anggaran_id' => $tahunId,
                'program' => $program->value,
                'jumlah' => $program->kuotaBawaan(),
                'terpilih' => 0,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ])->all();

            $baru += Kuota::insertOrIgnore($baris);
        });

        app(CatatAudit::class)->jalankan('pengaturan.kuota_bawaan', null, null, [
            'tahun_anggaran_id' => $tahunId, 'program' => $program->value, 'dibuat' => $baru,
        ]);

        return $baru;
    }
}
