<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Models\SuratPengantar;
use App\Modules\Verifikasi\Support\DaftarTerpilih;
use App\Modules\Wilayah\Models\Kuota;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * BPMN 03.2: operator desa/kelurahan mengembalikan usulan Dikirim ke pemohon dengan catatan (Perlu Revisi), selama
 * jadwal desa buka dan usulan program itu belum diajukan ke kecamatan. Pilihan kuota dilepas; setelah pemohon
 * mengajukan ulang, usulan kembali ke antrean desa (Dikirim).
 */
class KembalikanUsulanDesa
{
    public function jalankan(Usulan $usulan, User $user, string $catatan): Usulan
    {
        DaftarTerpilih::otorisasi($user, $usulan->desa_kelurahan_id);
        DaftarTerpilih::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program);

        if (mb_strlen(trim($catatan)) < 5) {
            throw new DomainException('Catatan untuk pemohon wajib diisi (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($usulan, $user, $catatan) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if ($kunci->status !== StatusUsulan::Dikirim) {
                throw new DomainException('Hanya usulan berstatus "Dikirim" yang dapat dikembalikan desa.');
            }

            $diajukan = SuratPengantar::where('desa_kelurahan_id', $kunci->desa_kelurahan_id)->where('tahun_anggaran_id', $kunci->tahun_anggaran_id)
                ->where('program', $kunci->program->value)->whereNotNull('diajukan_pada')->exists();

            if ($diajukan) {
                throw new DomainException('Usulan program ini sudah diajukan ke kecamatan; usulan tidak dapat dikembalikan desa.');
            }

            if ($kunci->terpilih_desa) {
                $kuota = Kuota::where('desa_kelurahan_id', $kunci->desa_kelurahan_id)->where('tahun_anggaran_id', $kunci->tahun_anggaran_id)->where('program', $kunci->program->value)->lockForUpdate()->first();
                $kunci->forceFill(['terpilih_desa' => false])->save();

                if ($kuota !== null && $kuota->terpilih > 0) {
                    $kuota->decrement('terpilih');
                }
            }

            return app(KembalikanUntukRevisi::class)->jalankan($kunci, $user, $catatan);
        });
    }
}
