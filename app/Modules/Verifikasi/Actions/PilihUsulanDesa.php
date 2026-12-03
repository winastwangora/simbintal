<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\StatusHasil;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Verifikasi\Exceptions\KuotaPenuhException;
use App\Modules\Verifikasi\Models\SuratPengantar;
use App\Modules\Verifikasi\Support\DaftarTerpilih;
use App\Modules\Wilayah\Models\Kuota;
use DomainException;
use Illuminate\Support\Facades\DB;

/** VDS-02, VAL-05, NFR-04: memilih usulan dalam kuota; kuota dikunci (lockForUpdate) sehingga tidak bisa terlampaui. */
class PilihUsulanDesa
{
    public function jalankan(Usulan $usulan, User $user): Usulan
    {
        DaftarTerpilih::otorisasi($user, $usulan->desa_kelurahan_id);
        DaftarTerpilih::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program);

        DB::transaction(function () use ($usulan, $user) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if ($kunci->status !== StatusUsulan::Dikirim) {
                throw new DomainException('Hanya usulan berstatus "Dikirim" yang dapat dipilih.');
            }

            if ($kunci->terpilih_desa) {
                throw new DomainException('Usulan ini sudah dipilih.');
            }

            $terkunci = SuratPengantar::where('desa_kelurahan_id', $kunci->desa_kelurahan_id)->where('tahun_anggaran_id', $kunci->tahun_anggaran_id)->where('program', $kunci->program->value)->whereNotNull('diajukan_pada')->exists();

            if ($terkunci) {
                throw new DomainException('Usulan program ini sudah diajukan ke kecamatan; pilihan tidak dapat diubah.');
            }

            if (HasilValidasi::where('usulan_id', $kunci->id)->where('hasil', StatusHasil::Diblokir->value)->exists()) {
                throw new DomainException('Usulan ini memiliki aturan validasi berstatus blokir dan tidak dapat dipilih.');
            }

            $kuota = Kuota::where('desa_kelurahan_id', $kunci->desa_kelurahan_id)->where('tahun_anggaran_id', $kunci->tahun_anggaran_id)->where('program', $kunci->program->value)->lockForUpdate()->first()
                ?? throw new DomainException('Kuota desa/kelurahan untuk program ini belum ditetapkan.');

            if ($kuota->jumlah !== null && $kuota->terpilih >= $kuota->jumlah) {
                throw new KuotaPenuhException;
            }

            $kunci->forceFill(['terpilih_desa' => true])->save();
            $kuota->increment('terpilih');
            app(CatatAudit::class)->jalankan('usulan.pilih_desa', $kunci, ['terpilih_desa' => false], ['terpilih_desa' => true], $user->getKey());
        });

        return $usulan->refresh();
    }
}
