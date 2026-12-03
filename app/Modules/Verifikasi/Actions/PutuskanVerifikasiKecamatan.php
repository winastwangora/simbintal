<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Models\KeputusanVerifikasi;
use App\Modules\Verifikasi\Support\KonteksKecamatan;
use DomainException;
use Illuminate\Support\Facades\DB;

/** US-9.1, VKC-02: Kasi PMD memutuskan disetujui, perlu_revisi, atau ditolak (catatan wajib selain disetujui). */
class PutuskanVerifikasiKecamatan
{
    public const KEPUTUSAN = ['disetujui', 'perlu_revisi', 'ditolak'];

    public function jalankan(Usulan $usulan, User $user, string $keputusan, ?string $catatan): Usulan
    {
        KonteksKecamatan::otorisasi($user, $usulan->kecamatan_id, 'kasi_kecamatan', 'verifikasi-kecamatan');
        KonteksKecamatan::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program);
        KonteksKecamatan::pastikanRekapTerbuka($usulan->kecamatan_id, $usulan->tahun_anggaran_id, $usulan->program);

        if (! in_array($keputusan, self::KEPUTUSAN, true)) {
            throw new DomainException('Keputusan tidak dikenal.');
        }

        $catatan = $catatan === null ? null : trim($catatan);

        if ($keputusan !== 'disetujui' && ($catatan === null || $catatan === '')) {
            throw new DomainException('Catatan wajib diisi untuk keputusan ini.');
        }

        return DB::transaction(function () use ($usulan, $user, $keputusan, $catatan) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if ($kunci->status !== StatusUsulan::DiajukanDesa) {
                throw new DomainException('Hanya usulan yang diajukan desa/kelurahan yang dapat diverifikasi.');
            }

            KeputusanVerifikasi::create(['usulan_id' => $kunci->id, 'jenjang' => 'kasi_kecamatan', 'user_id' => $user->id, 'keputusan' => $keputusan, 'catatan' => $catatan]);

            if ($keputusan === 'disetujui') {
                // Rekomendasi dari putaran sebelumnya tidak dihitung lagi.
                KeputusanVerifikasi::where('usulan_id', $kunci->id)->whereIn('jenjang', ['camat', 'mui_kecamatan'])->update(['berlaku' => false]);

                return app(UbahStatusUsulan::class)->jalankan($kunci, StatusUsulan::DiverifikasiKecamatan, $user, $catatan);
            }

            return $keputusan === 'ditolak'
                ? app(TolakUsulan::class)->jalankan($kunci, $user, (string) $catatan)
                : app(KembalikanUntukRevisi::class)->jalankan($kunci, $user, (string) $catatan);
        });
    }
}
