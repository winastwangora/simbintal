<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Verifikasi\Models\SuratPengantar;
use App\Modules\Verifikasi\Support\DaftarTerpilih;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\DB;

/** VDS-04: usulan terpilih menjadi diajukan_desa bila surat pengantar bertanda tangan sesuai daftar terpilih saat ini. */
class AjukanUsulanDesa
{
    /** @return int jumlah usulan yang diajukan */
    public function jalankan(User $user, TahunAnggaran $tahun, ProgramInsentif $program): int
    {
        $desaId = (int) $user->wilayah_id;
        DaftarTerpilih::otorisasi($user, $desaId);
        DaftarTerpilih::pastikanJadwalBuka($tahun->id, $program);

        $n = DB::transaction(function () use ($user, $tahun, $program, $desaId) {
            $surat = SuratPengantar::where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)->lockForUpdate()->first();

            if ($surat === null || $surat->path_ttd === null) {
                throw new DomainException('Unggah surat pengantar bertanda tangan Kepala Desa/Lurah terlebih dahulu.');
            }

            if ($surat->diajukan_pada !== null) {
                throw new DomainException('Usulan program ini sudah diajukan ke kecamatan.');
            }

            if ($surat->sidik_ttd !== DaftarTerpilih::sidik($desaId, $tahun->id, $program)) {
                throw new DomainException('Daftar usulan terpilih berubah sejak surat ditandatangani. Buat ulang dan unggah surat yang baru.');
            }

            $ubah = app(UbahStatusUsulan::class);
            $n = 0;

            foreach (DaftarTerpilih::terpilih($desaId, $tahun->id, $program)->where('status', StatusUsulan::Dikirim->value)->orderBy('id')->get() as $u) {
                $ubah->jalankan($u, StatusUsulan::DiajukanDesa, $user, null, true);
                $n++;
            }

            if ($n === 0) {
                throw new DomainException('Tidak ada usulan terpilih untuk diajukan.');
            }

            $surat->forceFill(['diajukan_pada' => now()])->save();

            return $n;
        });

        $desa = DesaKelurahan::findOrFail($desaId);
        Pemberitahuan::kirim(
            Pemberitahuan::kecamatan(['kasi_kecamatan'], $desa->kecamatan_id),
            'Usulan desa diajukan',
            "{$n} usulan {$program->label()} dari Desa/Kelurahan {$desa->nama} diajukan ke kecamatan.",
            '/app/verifikasi-kecamatan',
        );

        return $n;
    }
}
