<?php

namespace App\Modules\Verifikasi\Support;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/** Pembantu E8: otorisasi operator desa, jadwal verifikasi desa, dan daftar usulan terpilih beserta sidiknya. */
final class DaftarTerpilih
{
    /** Operator desa hanya bekerja pada desa/kelurahan miliknya (WilayahScope menjaga kueri, ini menjaga Action). */
    public static function otorisasi(User $user, int $desaId): void
    {
        if (! $user->hasRole('operator_desa') || ! $user->can('verifikasi-desa') || $user->wilayah_type !== PeranPetugas::DESA || $user->wilayah_id !== $desaId) {
            throw new AuthorizationException('Anda tidak berwenang atas desa/kelurahan ini.');
        }
    }

    public static function pastikanJadwalBuka(int $tahunId, ProgramInsentif $program): void
    {
        $jadwal = Jadwal::where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->where('tahap', TahapJadwal::VerifikasiDesa->value)->first();

        if ($jadwal === null || ! $jadwal->sedangBerlangsung()) {
            throw new DomainException('Tahap verifikasi desa/kelurahan untuk program ini sedang tidak dibuka.');
        }
    }

    /** @return Builder<Usulan> */
    public static function terpilih(int $desaId, int $tahunId, ProgramInsentif $program): Builder
    {
        return Usulan::withoutGlobalScopes()
            ->where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahunId)->where('program', $program->value)
            ->where('terpilih_desa', true)
            ->whereIn('status', [StatusUsulan::Dikirim->value, StatusUsulan::DiajukanDesa->value]);
    }

    public static function sidik(int $desaId, int $tahunId, ProgramInsentif $program): string
    {
        return hash('sha256', self::terpilih($desaId, $tahunId, $program)->orderBy('id')->pluck('id')->implode(','));
    }
}
