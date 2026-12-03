<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Verifikasi\Models\SuratPengantar;
use App\Modules\Verifikasi\Support\DaftarTerpilih;
use App\Modules\Verifikasi\Support\KlienPdf;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\Storage;

/** VDS-03: surat pengantar PDF dari daftar usulan terpilih saat ini; sidik daftar dicatat agar versi usang terdeteksi. */
class BuatSuratPengantar
{
    public function jalankan(User $user, TahunAnggaran $tahun, ProgramInsentif $program): SuratPengantar
    {
        $desaId = (int) $user->wilayah_id;
        DaftarTerpilih::otorisasi($user, $desaId);
        DaftarTerpilih::pastikanJadwalBuka($tahun->id, $program);

        $daftar = DaftarTerpilih::terpilih($desaId, $tahun->id, $program)->with('pemohon.pengguna')->orderBy('id')->get();

        if ($daftar->isEmpty()) {
            throw new DomainException('Pilih minimal satu usulan sebelum membuat surat pengantar.');
        }

        $desa = DesaKelurahan::with('kecamatan')->findOrFail($desaId);
        $html = view('pdf.surat-pengantar', ['desa' => $desa, 'tahun' => $tahun, 'program' => $program, 'daftar' => $daftar, 'tanggal' => now()])->render();
        $pdf = app(KlienPdf::class)->dariHtml($html);

        $surat = SuratPengantar::firstOrNew(['desa_kelurahan_id' => $desaId, 'tahun_anggaran_id' => $tahun->id, 'program' => $program->value]);

        if ($surat->diajukan_pada !== null) {
            throw new DomainException('Usulan program ini sudah diajukan ke kecamatan.');
        }

        $path = "surat-pengantar/{$desaId}/{$tahun->id}-{$program->value}-draf.pdf";
        Storage::disk('private')->put($path, $pdf);
        $surat->forceFill(['path_draf' => $path, 'sidik_draf' => DaftarTerpilih::sidik($desaId, $tahun->id, $program)])->save();
        app(CatatAudit::class)->jalankan('surat_pengantar.buat', $surat, null, ['program' => $program->value, 'jumlah' => $daftar->count()], $user->getKey());

        return $surat;
    }
}
