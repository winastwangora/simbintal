<?php

namespace App\Modules\Verifikasi\Support;

use App\Models\User;
use App\Modules\Verifikasi\Models\RekapKecamatan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;

/** Pembantu E10: otorisasi peran kabupaten dan jadwal validasi kabupaten/klarifikasi. */
final class KonteksKabupaten
{
    public static function otorisasi(User $user, string $peran, string $izin): void
    {
        if (! $user->hasRole($peran) || ! $user->can($izin)) {
            throw new AuthorizationException('Anda tidak berwenang untuk tindakan ini.');
        }
    }

    public static function pastikanJadwalBuka(int $tahunId, ProgramInsentif $program, TahapJadwal $tahap = TahapJadwal::ValidasiKabupaten): void
    {
        $jadwal = Jadwal::where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->where('tahap', $tahap->value)->first();

        if ($jadwal === null || ! $jadwal->sedangBerlangsung()) {
            throw new DomainException("Tahap {$tahap->label()} untuk program ini sedang tidak dibuka.");
        }
    }

    /** VKB-01: validasi kabupaten hanya atas usulan dari rekap kecamatan yang sudah ditutup dengan Berita Acara bertanda tangan. */
    public static function pastikanRekapDitutup(int $kecamatanId, int $tahunId, ProgramInsentif $program): void
    {
        $rekap = RekapKecamatan::with('beritaAcara')->where('kecamatan_id', $kecamatanId)->where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->first();

        if ($rekap === null || ! $rekap->ditutup() || $rekap->beritaAcara?->path_ttd === null) {
            throw new DomainException('Rekap kecamatan belum ditutup dengan Berita Acara bertanda tangan.');
        }
    }
}
