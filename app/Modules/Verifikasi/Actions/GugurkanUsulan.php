<?php

namespace App\Modules\Verifikasi\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Support\KonteksKabupaten;
use App\Modules\Verifikasi\Support\TemuanDuplikasi;
use DomainException;
use Illuminate\Support\Facades\DB;

/** BPMN 05.2, A-08: Tim Verifikator Kesra menggugurkan usulan dari temuan duplikasi dengan alasan tertulis (diaudit). */
class GugurkanUsulan
{
    public function jalankan(Usulan $usulan, User $user, string $alasan): Usulan
    {
        KonteksKabupaten::otorisasi($user, 'admin_kesra', 'validasi-kabupaten');
        KonteksKabupaten::pastikanJadwalBuka($usulan->tahun_anggaran_id, $usulan->program);
        $alasan = trim($alasan);

        if (mb_strlen($alasan) < 5) {
            throw new DomainException('Alasan menggugurkan wajib diisi (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($usulan, $user, $alasan) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if (! in_array($kunci->status, TemuanDuplikasi::STATUS_KABUPATEN, true)) {
                throw new DomainException('Hanya usulan di tahap kabupaten yang belum masuk daftar nominatif yang dapat digugurkan.');
            }

            app(TolakUsulan::class)->jalankan($kunci, $user, 'Digugurkan dari temuan duplikasi: '.$alasan);
            app(CatatAudit::class)->jalankan('usulan.gugurkan', $kunci, null, ['alasan' => $alasan], $user->getKey());

            return $kunci;
        });
    }
}
