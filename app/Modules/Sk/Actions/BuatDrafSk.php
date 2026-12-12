<?php

namespace App\Modules\Sk\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Nominatif\Models\DaftarNominatif;
use App\Modules\Sk\Enums\JenisSk;
use App\Modules\Sk\Jobs\GenerateDrafSk;
use App\Modules\Sk\Models\DrafSk;
use App\Modules\Verifikasi\Support\KonteksKabupaten;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\DB;

/** US-11.1, US-11.4: draf baru dari daftar nominatif terkunci; setiap pembuatan menaikkan versi. */
class BuatDrafSk
{
    public function jalankan(User $user, TahunAnggaran $tahun, ProgramInsentif $program, string $nomorSk): DrafSk
    {
        KonteksKabupaten::otorisasi($user, 'admin_kesra', 'kelola-draf-sk');
        $nomorSk = trim($nomorSk);

        if ($nomorSk === '' || mb_strlen($nomorSk) > 100) {
            throw new DomainException('Nomor SK wajib diisi (maksimal 100 karakter).');
        }

        $draf = DB::transaction(function () use ($user, $tahun, $program, $nomorSk) {
            $daftar = DaftarNominatif::where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)->lockForUpdate()->first();

            if ($daftar === null || ! $daftar->terkunci) {
                throw new DomainException('Daftar nominatif harus dikunci sebelum draf SK dibuat.');
            }

            NominalInsentif::wajib($tahun->id, $program);

            $versi = (int) DrafSk::where('daftar_nominatif_id', $daftar->id)->max('versi') + 1;
            $draf = DrafSk::create([
                'daftar_nominatif_id' => $daftar->id, 'jenis_sk' => JenisSk::untuk($program)->value, 'versi' => $versi,
                'nomor_sk' => $nomorSk, 'status' => 'menunggu', 'dibuat_oleh' => $user->getKey(),
            ]);
            app(CatatAudit::class)->jalankan('sk.draf_buat', $draf, null, ['versi' => $versi, 'program' => $program->value], $user->getKey());

            return $draf;
        });

        GenerateDrafSk::dispatch($draf->id);

        return $draf;
    }
}
