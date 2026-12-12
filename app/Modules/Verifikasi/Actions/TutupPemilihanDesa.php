<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Support\DaftarTerpilih;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use DomainException;

/**
 * VDS-04 [USULAN]: usulan yang tidak terpilih menjadi tidak_diajukan. Dijalankan operator desa (kapan saja selama
 * tahap berlangsung) atau sistem setelah batas akhir desa lewat (aktor null).
 */
class TutupPemilihanDesa
{
    /** @return int jumlah usulan yang ditutup */
    public function jalankan(int $desaId, int $tahunId, ProgramInsentif $program, ?User $aktor): int
    {
        $jadwal = Jadwal::where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->where('tahap', TahapJadwal::VerifikasiDesa->value)->first();

        if ($aktor !== null) {
            DaftarTerpilih::otorisasi($aktor, $desaId);
            DaftarTerpilih::pastikanJadwalBuka($tahunId, $program);
        } elseif ($jadwal === null || $jadwal->selesai->isFuture()) {
            throw new DomainException('Batas akhir verifikasi desa/kelurahan belum lewat.');
        }

        $ubah = app(UbahStatusUsulan::class);
        $n = 0;

        $tidak = Usulan::withoutGlobalScopes()->where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahunId)->where('program', $program->value)
            ->where('status', StatusUsulan::Dikirim->value)->where('terpilih_desa', false)->orderBy('id')->get();

        foreach ($tidak as $u) {
            $ubah->jalankan($u, StatusUsulan::TidakDiajukan, $aktor, 'Tidak terpilih dalam kuota desa/kelurahan.', true);
            $n++;
        }

        // Revisi dari desa (BPMN 03.2) yang tidak diajukan ulang sampai pemilihan ditutup.
        $revisi = Usulan::withoutGlobalScopes()->where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahunId)->where('program', $program->value)
            ->where('status', StatusUsulan::PerluRevisi->value)->where('kembali_ke_jenjang', StatusUsulan::Dikirim->value)->orderBy('id')->get();

        foreach ($revisi as $u) {
            $u->forceFill(['kembali_ke_jenjang' => null])->save();
            $ubah->jalankan($u, StatusUsulan::TidakDiajukan, $aktor, 'Revisi tidak diajukan ulang sampai pemilihan desa/kelurahan ditutup.', true);
            $n++;
        }

        return $n;
    }
}
