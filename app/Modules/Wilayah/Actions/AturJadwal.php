<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Carbon;

/** MD-07: tanggal buka dan tutup tiap tahap. */
class AturJadwal
{
    public function jalankan(int $tahunId, ProgramInsentif $program, TahapJadwal $tahap, Carbon $mulai, Carbon $selesai): Jadwal
    {
        if (! TahunAnggaran::whereKey($tahunId)->exists()) {
            throw new DomainException('Tahun anggaran tidak ditemukan.');
        }

        if ($selesai->lessThanOrEqualTo($mulai)) {
            throw new DomainException('Waktu selesai harus setelah waktu mulai.');
        }

        $j = Jadwal::firstOrNew(['tahun_anggaran_id' => $tahunId, 'program' => $program->value, 'tahap' => $tahap->value]);
        $sebelum = $j->exists ? ['mulai' => $j->mulai->toDateTimeString(), 'selesai' => $j->selesai->toDateTimeString()] : null;

        $j->mulai = $mulai;
        $j->selesai = $selesai;
        $j->save();

        app(CatatAudit::class)->jalankan('pengaturan.jadwal', $j, $sebelum, [
            'program' => $program->value, 'tahap' => $tahap->value,
            'mulai' => $mulai->toDateTimeString(), 'selesai' => $selesai->toDateTimeString(),
        ]);

        return $j;
    }
}
