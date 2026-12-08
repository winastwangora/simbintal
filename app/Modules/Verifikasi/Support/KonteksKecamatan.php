<?php

namespace App\Modules\Verifikasi\Support;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Models\KeputusanVerifikasi;
use App\Modules\Verifikasi\Models\RekapKecamatan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/** Pembantu E9: otorisasi petugas kecamatan per peran, jadwal verifikasi kecamatan, rekap, dan daftar rekomendasi. */
final class KonteksKecamatan
{
    /** Izin dan peran: Kasi PMD, Camat, MUI Kecamatan; semuanya terikat pada kecamatannya. */
    public static function otorisasi(User $user, int $kecamatanId, string $peran, string $izin): void
    {
        if (! $user->hasRole($peran) || ! $user->can($izin) || $user->wilayah_type !== PeranPetugas::KECAMATAN || $user->wilayah_id !== $kecamatanId) {
            throw new AuthorizationException('Anda tidak berwenang atas kecamatan ini.');
        }
    }

    public static function pastikanJadwalBuka(int $tahunId, ProgramInsentif $program): void
    {
        $jadwal = Jadwal::where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->where('tahap', TahapJadwal::VerifikasiKecamatan->value)->first();

        if ($jadwal === null || ! $jadwal->sedangBerlangsung()) {
            throw new DomainException('Tahap verifikasi kecamatan untuk program ini sedang tidak dibuka.');
        }
    }

    public static function pastikanRekapTerbuka(int $kecamatanId, int $tahunId, ProgramInsentif $program): void
    {
        $rekap = RekapKecamatan::where('kecamatan_id', $kecamatanId)->where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->first();

        if ($rekap?->ditutup()) {
            throw new DomainException('Rekap kecamatan untuk program ini sudah ditutup.');
        }
    }

    /** Usulan yang dikembalikan Tim Kesra lewat klarifikasi dan belum direkomendasikan ulang. */
    public static function dalamKlarifikasi(Usulan $usulan): bool
    {
        return KeputusanVerifikasi::where('usulan_id', $usulan->id)->where('jenjang', 'kesra')->where('keputusan', 'klarifikasi')->where('berlaku', true)->exists();
    }

    /** Usulan biasa: jadwal verifikasi kecamatan buka dan rekap terbuka. Usulan klarifikasi: masa klarifikasi buka. */
    public static function pastikanBisaDiputuskan(Usulan $usulan): void
    {
        if (self::dalamKlarifikasi($usulan)) {
            KonteksKabupaten::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program, TahapJadwal::Klarifikasi);

            return;
        }

        self::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program);
        self::pastikanRekapTerbuka($usulan->kecamatan_id, $usulan->tahun_anggaran_id, $usulan->program);
    }

    public static function bisaDiputuskan(Usulan $usulan): bool
    {
        try {
            self::pastikanBisaDiputuskan($usulan);
        } catch (DomainException) {
            return false;
        }

        return true;
    }

    /** @return Builder<Usulan> */
    public static function usulan(int $kecamatanId, int $tahunId, ProgramInsentif $program): Builder
    {
        return Usulan::withoutGlobalScopes()->where('kecamatan_id', $kecamatanId)->where('tahun_anggaran_id', $tahunId)->where('program', $program->value);
    }

    /** Usulan yang belum berkeputusan akhir di kecamatan (masih menunggu Kasi, Camat/MUI, atau revisi). */
    public static function jumlahBelumFinal(int $kecamatanId, int $tahunId, ProgramInsentif $program): int
    {
        return self::usulan($kecamatanId, $tahunId, $program)
            ->whereIn('status', [StatusUsulan::DiajukanDesa->value, StatusUsulan::DiverifikasiKecamatan->value, StatusUsulan::PerluRevisi->value])
            ->count();
    }

    public static function sidikRekomendasi(int $kecamatanId, int $tahunId, ProgramInsentif $program): string
    {
        return hash('sha256', self::usulan($kecamatanId, $tahunId, $program)->where('status', StatusUsulan::DirekomendasikanKecamatan->value)->orderBy('id')->pluck('id')->implode(','));
    }
}
