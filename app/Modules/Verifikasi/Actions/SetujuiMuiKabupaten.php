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

/** US-10.2, VKB-03: MUI Kabupaten menyetujui, atau mengembalikan dengan catatan. */
class SetujuiMuiKabupaten
{
    public function jalankan(Usulan $usulan, User $user, bool $setuju, ?string $catatan): Usulan
    {
        KonteksKabupaten::otorisasi($user, 'mui_kabupaten', 'setujui-mui-kabupaten');
        KonteksKabupaten::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program);

        $catatan = $catatan === null ? null : trim($catatan);

        if (! $setuju && ($catatan === null || $catatan === '')) {
            throw new DomainException('Catatan wajib diisi bila usulan dikembalikan.');
        }

        return DB::transaction(function () use ($usulan, $user, $setuju, $catatan) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if ($kunci->status !== StatusUsulan::DivalidasiKesra) {
                throw new DomainException('Hanya usulan yang sudah divalidasi Bagian Kesra yang dapat disetujui.');
            }

            KeputusanVerifikasi::create(['usulan_id' => $kunci->id, 'jenjang' => 'mui_kabupaten', 'user_id' => $user->id, 'keputusan' => $setuju ? 'disetujui' : 'mengembalikan', 'catatan' => $catatan]);

            return $setuju
                ? app(UbahStatusUsulan::class)->jalankan($kunci, StatusUsulan::DisetujuiMuiKabupaten, $user, $catatan)
                : app(KembalikanUntukRevisi::class)->jalankan($kunci, $user, (string) $catatan);
        });
    }
}
