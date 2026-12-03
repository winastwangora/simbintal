<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Verifikasi\Models\BeritaAcara;
use App\Modules\Verifikasi\Models\RekapKecamatan;
use App\Modules\Verifikasi\Support\KlienPdf;
use App\Modules\Verifikasi\Support\KonteksKecamatan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\Storage;

/** VKC-04/VKC-06: Berita Acara PDF otomatis dari usulan yang direkomendasikan; hanya bila tidak ada usulan yang belum berkeputusan. */
class BuatBeritaAcara
{
    public function jalankan(User $user, TahunAnggaran $tahun, ProgramInsentif $program): BeritaAcara
    {
        $kecId = (int) $user->wilayah_id;
        KonteksKecamatan::otorisasi($user, $kecId, 'kasi_kecamatan', 'kelola-rekap-kecamatan');
        KonteksKecamatan::pastikanRekapTerbuka($kecId, $tahun->id, $program);

        if (KonteksKecamatan::jumlahBelumFinal($kecId, $tahun->id, $program) > 0) {
            throw new DomainException('Masih ada usulan yang belum berkeputusan akhir.');
        }

        $daftar = KonteksKecamatan::usulan($kecId, $tahun->id, $program)->where('status', StatusUsulan::DirekomendasikanKecamatan->value)->with(['pemohon.pengguna', 'desaKelurahan'])->orderBy('id')->get();

        if ($daftar->isEmpty()) {
            throw new DomainException('Belum ada usulan yang direkomendasikan.');
        }

        $kec = Kecamatan::findOrFail($kecId);
        $html = view('pdf.berita-acara', ['kecamatan' => $kec, 'tahun' => $tahun, 'program' => $program, 'daftar' => $daftar, 'tanggal' => now()])->render();
        $pdf = app(KlienPdf::class)->dariHtml($html);

        $rekap = RekapKecamatan::firstOrCreate(['kecamatan_id' => $kecId, 'tahun_anggaran_id' => $tahun->id, 'program' => $program->value]);
        $ba = BeritaAcara::firstOrNew(['rekap_kecamatan_id' => $rekap->id]);
        $path = "berita-acara/{$kecId}/{$tahun->id}-{$program->value}-draf.pdf";
        Storage::disk('private')->put($path, $pdf);
        $ba->forceFill(['path_draf' => $path, 'sidik_draf' => KonteksKecamatan::sidikRekomendasi($kecId, $tahun->id, $program)])->save();
        app(CatatAudit::class)->jalankan('berita_acara.buat', $ba, null, ['program' => $program->value, 'jumlah' => $daftar->count()], $user->getKey());

        return $ba;
    }
}
