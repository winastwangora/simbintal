<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Verifikasi\Models\BeritaAcara;
use App\Modules\Verifikasi\Models\RekapKecamatan;
use App\Modules\Verifikasi\Support\KonteksKecamatan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\Storage;

/** VKC-06: unggah Berita Acara bertanda tangan (PDF, maks 5 MB) untuk daftar rekomendasi yang sama dengan drafnya. */
class UnggahBeritaAcara
{
    public const MAKS_BYTE = 5 * 1024 * 1024;

    public function jalankan(User $user, TahunAnggaran $tahun, ProgramInsentif $program, string $isi): BeritaAcara
    {
        $kecId = (int) $user->wilayah_id;
        KonteksKecamatan::otorisasi($user, $kecId, 'kasi_kecamatan', 'kelola-rekap-kecamatan');
        KonteksKecamatan::pastikanRekapTerbuka($kecId, $tahun->id, $program);

        if (strlen($isi) > self::MAKS_BYTE) {
            throw new DomainException('Ukuran berkas maksimal 5 MB.');
        }

        if (! str_starts_with($isi, '%PDF-') || (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) !== 'application/pdf') {
            throw new DomainException('Berita Acara bertanda tangan harus berupa berkas PDF.');
        }

        $rekap = RekapKecamatan::where('kecamatan_id', $kecId)->where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)->first();
        $ba = $rekap?->beritaAcara;

        if ($ba === null || $ba->path_draf === null) {
            throw new DomainException('Buat Berita Acara terlebih dahulu.');
        }

        $sidik = KonteksKecamatan::sidikRekomendasi($kecId, $tahun->id, $program);

        if ($ba->sidik_draf !== $sidik) {
            throw new DomainException('Daftar usulan direkomendasikan berubah sejak Berita Acara dibuat. Buat ulang Berita Acara.');
        }

        $path = "berita-acara/{$kecId}/{$tahun->id}-{$program->value}-ttd.pdf";
        Storage::disk('private')->put($path, $isi);
        $ba->forceFill(['path_ttd' => $path, 'sidik_ttd' => $sidik])->save();
        app(CatatAudit::class)->jalankan('berita_acara.unggah_ttd', $ba, null, ['program' => $program->value], $user->getKey());

        return $ba;
    }
}
