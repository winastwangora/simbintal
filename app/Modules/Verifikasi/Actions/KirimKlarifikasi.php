<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Models\KeputusanVerifikasi;
use App\Modules\Verifikasi\Models\RekapKecamatan;
use App\Modules\Verifikasi\Support\KonteksKabupaten;
use App\Modules\Wilayah\Enums\TahapJadwal;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * US-10.5, VKB-06: dalam masa klarifikasi, Admin Kesra mengembalikan usulan ke jenjang kecamatan. Rekap kecamatan
 * dibuka kembali agar Kasi PMD, Camat, dan MUI Kecamatan dapat memutuskan ulang; Berita Acara lama menjadi usang.
 */
class KirimKlarifikasi
{
    public function jalankan(Usulan $usulan, User $user, string $catatan): Usulan
    {
        KonteksKabupaten::otorisasi($user, 'admin_kesra', 'validasi-kabupaten');
        KonteksKabupaten::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program, TahapJadwal::Klarifikasi);

        if (trim($catatan) === '') {
            throw new DomainException('Catatan klarifikasi wajib diisi.');
        }

        return DB::transaction(function () use ($usulan, $user, $catatan) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if (! in_array($kunci->status, [StatusUsulan::DirekomendasikanKecamatan, StatusUsulan::DivalidasiKesra, StatusUsulan::DisetujuiMuiKabupaten], true)) {
                throw new DomainException('Klarifikasi hanya untuk usulan yang belum masuk daftar nominatif.');
            }

            KeputusanVerifikasi::where('usulan_id', $kunci->id)->whereIn('jenjang', ['camat', 'mui_kecamatan'])->update(['berlaku' => false]);
            KeputusanVerifikasi::create(['usulan_id' => $kunci->id, 'jenjang' => 'kesra', 'user_id' => $user->id, 'keputusan' => 'klarifikasi', 'catatan' => trim($catatan)]);
            $kunci->forceFill(['kembali_ke_jenjang' => StatusUsulan::DiverifikasiKecamatan->value])->save();

            $rekap = RekapKecamatan::where('kecamatan_id', $kunci->kecamatan_id)->where('tahun_anggaran_id', $kunci->tahun_anggaran_id)->where('program', $kunci->program->value)->first();

            if ($rekap?->ditutup()) {
                $rekap->forceFill(['status' => 'terbuka', 'ditutup_oleh' => null, 'ditutup_pada' => null])->save();
                app(CatatAudit::class)->jalankan('rekap_kecamatan.buka_kembali', $rekap, null, ['alasan' => 'klarifikasi'], $user->getKey());
            }

            return app(UbahStatusUsulan::class)->jalankan($kunci, StatusUsulan::PerluRevisi, $user, trim($catatan));
        });
    }
}
