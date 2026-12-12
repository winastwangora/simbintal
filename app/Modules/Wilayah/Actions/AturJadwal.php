<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Carbon;

/** MD-07: tanggal buka dan tutup tiap tahap; batas akhir antartahap berurutan (ck_jadwal_urut); tahun lewat tidak diubah. */
class AturJadwal
{
    public function jalankan(int $tahunId, ProgramInsentif $program, TahapJadwal $tahap, Carbon $mulai, Carbon $selesai): Jadwal
    {
        TahunAnggaran::pastikanBisaDiatur($tahunId);

        if ($selesai->lessThanOrEqualTo($mulai)) {
            throw new DomainException('Waktu selesai harus setelah waktu mulai.');
        }

        $this->pastikanUrut($tahunId, $program, $tahap, $selesai);

        $j = Jadwal::firstOrNew(['tahun_anggaran_id' => $tahunId, 'program' => $program->value, 'tahap' => $tahap->value]);
        $sebelum = $j->exists ? ['mulai' => $j->mulai->toDateTimeString(), 'selesai' => $j->selesai->toDateTimeString()] : null;

        if ($j->exists && ! $j->mulai->equalTo($mulai)) {
            $j->diumumkan_pada = null;
        }

        $j->mulai = $mulai;
        $j->selesai = $selesai;
        $j->save();

        app(CatatAudit::class)->jalankan('pengaturan.jadwal', $j, $sebelum, [
            'program' => $program->value, 'tahap' => $tahap->value,
            'mulai' => $mulai->toDateTimeString(), 'selesai' => $selesai->toDateTimeString(),
        ]);

        return $j;
    }

    private function pastikanUrut(int $tahunId, ProgramInsentif $program, TahapJadwal $tahap, Carbon $selesai): void
    {
        $lain = Jadwal::where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->where('tahap', '!=', $tahap->value)->get();

        foreach ($lain as $j) {
            $batas = $j->selesai->translatedFormat('j F Y H:i');

            if (in_array($j->tahap, $tahap->sebelumnya(), true) && $selesai->lessThan($j->selesai)) {
                throw new DomainException("Batas akhir {$tahap->namaSingkat()} tidak boleh sebelum batas akhir {$j->tahap->namaSingkat()} ({$batas}).");
            }

            if (in_array($tahap, $j->tahap->sebelumnya(), true) && $selesai->greaterThan($j->selesai)) {
                throw new DomainException("Batas akhir {$tahap->namaSingkat()} tidak boleh setelah batas akhir {$j->tahap->namaSingkat()} ({$batas}).");
            }
        }
    }
}
