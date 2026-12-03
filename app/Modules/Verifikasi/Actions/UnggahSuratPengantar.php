<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Verifikasi\Models\SuratPengantar;
use App\Modules\Verifikasi\Support\DaftarTerpilih;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\Storage;

/** VDS-03: unggah surat pengantar bertanda tangan (PDF, maks 5 MB) untuk daftar terpilih yang sama dengan drafnya. */
class UnggahSuratPengantar
{
    public const MAKS_BYTE = 5 * 1024 * 1024;

    public function jalankan(User $user, TahunAnggaran $tahun, ProgramInsentif $program, string $isi): SuratPengantar
    {
        $desaId = (int) $user->wilayah_id;
        DaftarTerpilih::otorisasi($user, $desaId);
        DaftarTerpilih::pastikanJadwalBuka($tahun->id, $program);

        if (strlen($isi) > self::MAKS_BYTE) {
            throw new DomainException('Ukuran berkas maksimal 5 MB.');
        }

        if (! str_starts_with($isi, '%PDF-') || (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) !== 'application/pdf') {
            throw new DomainException('Surat bertanda tangan harus berupa berkas PDF.');
        }

        $surat = SuratPengantar::where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)->first();

        if ($surat === null || $surat->path_draf === null) {
            throw new DomainException('Buat dan cetak surat pengantar terlebih dahulu.');
        }

        if ($surat->diajukan_pada !== null) {
            throw new DomainException('Usulan program ini sudah diajukan ke kecamatan.');
        }

        $sidik = DaftarTerpilih::sidik($desaId, $tahun->id, $program);

        if ($surat->sidik_draf !== $sidik) {
            throw new DomainException('Daftar usulan terpilih berubah sejak surat dibuat. Buat ulang surat pengantar lalu tanda tangani.');
        }

        $path = "surat-pengantar/{$desaId}/{$tahun->id}-{$program->value}-ttd.pdf";
        Storage::disk('private')->put($path, $isi);
        $surat->forceFill(['path_ttd' => $path, 'sidik_ttd' => $sidik])->save();
        app(CatatAudit::class)->jalankan('surat_pengantar.unggah_ttd', $surat, null, ['program' => $program->value], $user->getKey());

        return $surat;
    }
}
