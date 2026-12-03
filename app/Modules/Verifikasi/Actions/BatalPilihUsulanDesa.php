<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Models\SuratPengantar;
use App\Modules\Verifikasi\Support\DaftarTerpilih;
use App\Modules\Wilayah\Models\Kuota;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Membatalkan pilihan (mengembalikan kuota) selama belum diajukan ke kecamatan. */
class BatalPilihUsulanDesa
{
    public function jalankan(Usulan $usulan, User $user): Usulan
    {
        DaftarTerpilih::otorisasi($user, $usulan->desa_kelurahan_id);
        DaftarTerpilih::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program);

        DB::transaction(function () use ($usulan, $user) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if ($kunci->status !== StatusUsulan::Dikirim || ! $kunci->terpilih_desa) {
                throw new DomainException('Usulan ini tidak sedang dipilih.');
            }

            $terkunci = SuratPengantar::where('desa_kelurahan_id', $kunci->desa_kelurahan_id)->where('tahun_anggaran_id', $kunci->tahun_anggaran_id)->where('program', $kunci->program->value)->whereNotNull('diajukan_pada')->exists();

            if ($terkunci) {
                throw new DomainException('Usulan program ini sudah diajukan ke kecamatan; pilihan tidak dapat diubah.');
            }

            $kuota = Kuota::where('desa_kelurahan_id', $kunci->desa_kelurahan_id)->where('tahun_anggaran_id', $kunci->tahun_anggaran_id)->where('program', $kunci->program->value)->lockForUpdate()->first();

            $kunci->forceFill(['terpilih_desa' => false])->save();

            if ($kuota !== null && $kuota->terpilih > 0) {
                $kuota->decrement('terpilih');
            }

            app(CatatAudit::class)->jalankan('usulan.batal_pilih_desa', $kunci, ['terpilih_desa' => true], ['terpilih_desa' => false], $user->getKey());
        });

        return $usulan->refresh();
    }
}
