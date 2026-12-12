<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Models\RekapKecamatan;
use App\Modules\Verifikasi\Support\KonteksKecamatan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\DB;

/** US-9.3, VKC-04: tutup rekap hanya bila semua usulan berkeputusan akhir dan Berita Acara bertanda tangan sesuai daftar. */
class TutupRekapKecamatan
{
    public function jalankan(User $user, TahunAnggaran $tahun, ProgramInsentif $program): RekapKecamatan
    {
        $kecId = (int) $user->wilayah_id;
        KonteksKecamatan::otorisasi($user, $kecId, 'kasi_kecamatan', 'kelola-rekap-kecamatan');

        $rekap = DB::transaction(function () use ($user, $tahun, $program, $kecId) {
            $rekap = RekapKecamatan::where('kecamatan_id', $kecId)->where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)->lockForUpdate()->first();

            if ($rekap === null || $rekap->beritaAcara?->path_ttd === null) {
                throw new DomainException('Unggah Berita Acara bertanda tangan terlebih dahulu.');
            }

            if ($rekap->ditutup()) {
                throw new DomainException('Rekap kecamatan untuk program ini sudah ditutup.');
            }

            if (KonteksKecamatan::jumlahBelumFinal($kecId, $tahun->id, $program) > 0) {
                throw new DomainException('Masih ada usulan yang belum berkeputusan akhir.');
            }

            if ($rekap->beritaAcara->sidik_ttd !== KonteksKecamatan::sidikRekomendasi($kecId, $tahun->id, $program)) {
                throw new DomainException('Daftar usulan direkomendasikan berubah sejak Berita Acara ditandatangani. Buat ulang dan unggah Berita Acara.');
            }

            $rekap->forceFill(['status' => 'ditutup', 'ditutup_oleh' => $user->id, 'ditutup_pada' => now()])->save();
            app(CatatAudit::class)->jalankan('rekap_kecamatan.tutup', $rekap, null, ['program' => $program->value], $user->getKey());

            return $rekap;
        });

        $siap = Usulan::withoutGlobalScopes()->where('kecamatan_id', $kecId)->where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)
            ->where('status', StatusUsulan::DirekomendasikanKecamatan->value)->count();
        Pemberitahuan::kirim(
            Pemberitahuan::petugas(['admin_kesra']),
            'Rekap kecamatan ditutup',
            'Rekap Kecamatan '.Kecamatan::whereKey($kecId)->value('nama')." ({$program->label()}) ditutup: {$siap} usulan siap divalidasi.",
            '/app/verifikasi-kabupaten',
        );

        return $rekap;
    }
}
