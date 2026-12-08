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

/**
 * US-9.2, VKC-03: Camat dan Ketua MUI Kecamatan masing-masing merekomendasikan atau mengembalikan (catatan wajib).
 * Usulan menjadi direkomendasikan_kecamatan hanya setelah KEDUANYA merekomendasikan.
 */
class BeriRekomendasiKecamatan
{
    private const PERAN = [
        'camat' => ['izin' => 'rekomendasi-camat'],
        'mui_kecamatan' => ['izin' => 'rekomendasi-mui-kecamatan'],
    ];

    public function jalankan(Usulan $usulan, User $user, string $peran, bool $merekomendasikan, ?string $catatan): Usulan
    {
        $izin = self::PERAN[$peran]['izin'] ?? throw new DomainException('Peran rekomendasi tidak dikenal.');
        KonteksKecamatan::otorisasi($user, $usulan->kecamatan_id, $peran, $izin);
        KonteksKecamatan::pastikanBisaDiputuskan($usulan);

        $catatan = $catatan === null ? null : trim($catatan);

        if (! $merekomendasikan && ($catatan === null || $catatan === '')) {
            throw new DomainException('Catatan wajib diisi bila usulan dikembalikan.');
        }

        return DB::transaction(function () use ($usulan, $user, $peran, $merekomendasikan, $catatan) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if ($kunci->status !== StatusUsulan::DiverifikasiKecamatan) {
                throw new DomainException('Rekomendasi hanya dapat diberikan pada usulan yang sudah diverifikasi Kasi PMD.');
            }

            if (KeputusanVerifikasi::where('usulan_id', $kunci->id)->where('jenjang', $peran)->where('berlaku', true)->exists()) {
                throw new DomainException('Rekomendasi Anda untuk usulan ini sudah tercatat.');
            }

            KeputusanVerifikasi::create(['usulan_id' => $kunci->id, 'jenjang' => $peran, 'user_id' => $user->id, 'keputusan' => $merekomendasikan ? 'merekomendasikan' : 'mengembalikan', 'catatan' => $catatan]);

            if (! $merekomendasikan) {
                return app(KembalikanUntukRevisi::class)->jalankan($kunci, $user, (string) $catatan);
            }

            $lengkap = KeputusanVerifikasi::where('usulan_id', $kunci->id)->where('berlaku', true)->where('keputusan', 'merekomendasikan')->whereIn('jenjang', ['camat', 'mui_kecamatan'])->distinct()->count('jenjang') === 2;

            if (! $lengkap) {
                return $kunci;
            }

            KeputusanVerifikasi::where('usulan_id', $kunci->id)->where('jenjang', 'kesra')->where('keputusan', 'klarifikasi')->update(['berlaku' => false]);

            return app(UbahStatusUsulan::class)->jalankan($kunci, StatusUsulan::DirekomendasikanKecamatan, $user, 'Direkomendasikan Camat dan Ketua MUI Kecamatan.');
        });
    }
}
