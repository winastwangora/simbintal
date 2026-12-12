<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Models\KeputusanVerifikasi;
use App\Modules\Verifikasi\Support\KonteksKabupaten;
use DomainException;
use Illuminate\Support\Facades\DB;

/** US-10.1, VKB-01: Tim Verifikator Kesra memutuskan usulan dari rekap kecamatan yang sudah ditutup. */
class ValidasiKabupaten
{
    public const KEPUTUSAN = ['disetujui', 'perlu_revisi', 'ditolak'];

    public function jalankan(Usulan $usulan, User $user, string $keputusan, ?string $catatan, bool $massal = false): Usulan
    {
        KonteksKabupaten::otorisasi($user, 'admin_kesra', 'validasi-kabupaten');
        KonteksKabupaten::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program);
        KonteksKabupaten::pastikanRekapDitutup($usulan->kecamatan_id, $usulan->tahun_anggaran_id, $usulan->program);

        if (! in_array($keputusan, self::KEPUTUSAN, true)) {
            throw new DomainException('Keputusan tidak dikenal.');
        }

        $catatan = $catatan === null ? null : trim($catatan);

        if ($keputusan !== 'disetujui' && ($catatan === null || $catatan === '')) {
            throw new DomainException('Catatan wajib diisi untuk keputusan ini.');
        }

        return DB::transaction(function () use ($usulan, $user, $keputusan, $catatan, $massal) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if ($kunci->status !== StatusUsulan::DirekomendasikanKecamatan) {
                throw new DomainException('Hanya usulan yang direkomendasikan kecamatan yang dapat divalidasi.');
            }

            KeputusanVerifikasi::create(['usulan_id' => $kunci->id, 'jenjang' => 'kesra', 'user_id' => $user->id, 'keputusan' => $keputusan, 'catatan' => $catatan]);

            return match ($keputusan) {
                'disetujui' => app(UbahStatusUsulan::class)->jalankan($kunci, StatusUsulan::DivalidasiKesra, $user, $catatan, $massal),
                'ditolak' => app(TolakUsulan::class)->jalankan($kunci, $user, (string) $catatan),
                default => app(KembalikanUntukRevisi::class)->jalankan($kunci, $user, (string) $catatan),
            };
        });
    }
}
