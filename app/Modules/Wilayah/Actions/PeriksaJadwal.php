<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Exceptions\DiLuarJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Illuminate\Support\Carbon;

/**
 * Penegakan jadwal di server (MD-07). Setiap Action yang mengubah usulan memanggil pastikan() sebelum
 * bekerja; tombol di antarmuka memakai terbuka() untuk menonaktifkan diri. Gagal tertutup: tanpa tahun
 * anggaran aktif atau tanpa jadwal untuk tahap itu, tahap dianggap tertutup.
 */
class PeriksaJadwal
{
    public function terbuka(ProgramInsentif $program, TahapJadwal $tahap, ?Carbon $saat = null): bool
    {
        return $this->jadwal($program, $tahap)?->sedangBerlangsung($saat) ?? false;
    }

    /** @throws DiLuarJadwal */
    public function pastikan(ProgramInsentif $program, TahapJadwal $tahap, ?Carbon $saat = null): void
    {
        $tahun = TahunAnggaran::aktif();

        if ($tahun === null) {
            throw new DiLuarJadwal('Tidak ada tahun anggaran aktif.');
        }

        $j = Jadwal::where(['tahun_anggaran_id' => $tahun->id, 'program' => $program->value, 'tahap' => $tahap->value])->first();

        if ($j === null) {
            throw new DiLuarJadwal("Jadwal {$tahap->label()} untuk {$program->label()} belum ditetapkan.");
        }

        $saat ??= now();

        if ($saat->lessThan($j->mulai)) {
            throw new DiLuarJadwal("{$tahap->label()} belum dibuka. Dibuka {$j->mulai->translatedFormat('j F Y H:i')} WIB.");
        }

        if ($saat->greaterThan($j->selesai)) {
            throw new DiLuarJadwal("{$tahap->label()} sudah ditutup pada {$j->selesai->translatedFormat('j F Y H:i')} WIB.");
        }
    }

    private function jadwal(ProgramInsentif $program, TahapJadwal $tahap): ?Jadwal
    {
        $tahun = TahunAnggaran::aktif();

        return $tahun === null ? null : Jadwal::where(['tahun_anggaran_id' => $tahun->id, 'program' => $program->value, 'tahap' => $tahap->value])->first();
    }
}
