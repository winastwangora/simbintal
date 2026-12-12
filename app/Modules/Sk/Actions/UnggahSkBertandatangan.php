<?php

namespace App\Modules\Sk\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use App\Modules\Sk\Models\DrafSk;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Support\KonteksKabupaten;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** US-11.5: SK bertanda tangan (PDF) menetapkan seluruh usulan pada daftar nominatif. */
class UnggahSkBertandatangan
{
    public const MAKS_BYTE = 10 * 1024 * 1024;

    /** @return int jumlah usulan ditetapkan */
    public function jalankan(User $user, DrafSk $draf, string $isi): int
    {
        KonteksKabupaten::otorisasi($user, 'admin_kesra', 'unggah-sk');

        if (strlen($isi) > self::MAKS_BYTE) {
            throw new DomainException('Ukuran berkas maksimal 10 MB.');
        }

        if (! str_starts_with($isi, '%PDF-') || (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) !== 'application/pdf') {
            throw new DomainException('SK bertanda tangan harus berupa berkas PDF.');
        }

        [$n, $perDesa, $nomor] = DB::transaction(function () use ($user, $draf, $isi) {
            $draf = DrafSk::with('daftar')->lockForUpdate()->findOrFail($draf->id);
            $daftar = $draf->daftar;

            if ($draf->usang || ! $daftar->terkunci) {
                throw new DomainException('Draf SK sudah usang karena kunci nominatif dibuka. Buat draf baru.');
            }

            if ($draf->status !== 'selesai') {
                throw new DomainException('Draf SK belum selesai dibuat.');
            }

            if (DrafSk::where('daftar_nominatif_id', $daftar->id)->where('versi', '>', $draf->versi)->exists()) {
                throw new DomainException('Ada draf yang lebih baru; unggah SK untuk versi terbaru.');
            }

            if ($draf->path_sk_ttd !== null) {
                throw new DomainException('SK bertanda tangan sudah diunggah untuk draf ini.');
            }

            $path = "sk/{$daftar->id}/v{$draf->versi}/sk-ttd.pdf";
            Storage::disk('private')->put($path, $isi);
            $draf->forceFill(['path_sk_ttd' => $path])->save();

            $ubah = app(UbahStatusUsulan::class);
            $n = 0;

            $semua = Usulan::withoutGlobalScopes()->where('tahun_anggaran_id', $daftar->tahun_anggaran_id)->where('program', $daftar->program->value)
                ->where('status', StatusUsulan::Nominatif->value)->orderBy('id')->get();

            foreach ($semua as $u) {
                $ubah->jalankan($u, StatusUsulan::SkDitetapkan, $user, "SK {$draf->nomor_sk} ditetapkan.", true);
                $n++;
            }

            app(CatatAudit::class)->jalankan('sk.ttd_unggah', $draf, null, ['versi' => $draf->versi, 'jumlah' => $n], $user->getKey());

            return [$n, $semua->countBy('desa_kelurahan_id'), $draf->nomor_sk];
        });

        foreach ($perDesa as $desaId => $jumlah) {
            Pemberitahuan::kirim(Pemberitahuan::operatorDesa((int) $desaId), 'SK ditetapkan', "SK {$nomor} ditetapkan: {$jumlah} penerima insentif dari desa/kelurahan Anda.", '/app/verifikasi-desa');
        }

        return $n;
    }
}
