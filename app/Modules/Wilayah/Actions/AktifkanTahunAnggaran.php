<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\DB;

/** MD-02: hanya satu tahun anggaran aktif; setiap perubahan tercatat di audit. */
class AktifkanTahunAnggaran
{
    public function buat(int $tahun): TahunAnggaran
    {
        if ($tahun < 2000 || $tahun > 2100) {
            throw new DomainException('Tahun anggaran tidak valid.');
        }

        if (TahunAnggaran::where('tahun', $tahun)->exists()) {
            throw new DomainException("Tahun anggaran {$tahun} sudah ada.");
        }

        $t = TahunAnggaran::create(['tahun' => $tahun, 'aktif' => false]);
        app(CatatAudit::class)->jalankan('wilayah.tahun_anggaran.buat', $t, null, ['tahun' => $tahun]);
        $this->lengkapiParameter($t);

        return $t;
    }

    public function jalankan(TahunAnggaran $tahun): TahunAnggaran
    {
        return DB::transaction(function () use ($tahun) {
            $sebelum = TahunAnggaran::aktif();

            if ($sebelum?->is($tahun)) {
                return $tahun;
            }

            // Nonaktifkan dulu agar indeks unik aktif_unik tidak bertabrakan.
            TahunAnggaran::where('aktif', true)->get()->each->update(['aktif' => false]);
            $tahun->update(['aktif' => true]);
            $this->lengkapiParameter($tahun);

            app(CatatAudit::class)->jalankan(
                'wilayah.tahun_anggaran.aktifkan',
                $tahun,
                ['tahun_aktif' => $sebelum?->tahun],
                ['tahun_aktif' => $tahun->tahun],
            );

            return $tahun->refresh();
        });
    }

    private function lengkapiParameter(TahunAnggaran $tahun): void
    {
        $aktif = TahunAnggaran::aktif();

        if ($aktif !== null && $tahun->tahun < $aktif->tahun) {
            return;
        }

        foreach (ProgramInsentif::cases() as $program) {
            app(SalinParameterBawaan::class)->jalankan($tahun->id, $program);
        }
    }
}
