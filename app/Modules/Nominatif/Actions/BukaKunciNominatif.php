<?php

namespace App\Modules\Nominatif\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Nominatif\Models\DaftarNominatif;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use App\Modules\Sk\Models\DrafSk;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Support\KonteksKabupaten;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\DB;

/** US-10.4, VKB-05: buka kunci dengan alasan wajib dan tercatat audit. Draf SK yang ada ditandai usang. */
class BukaKunciNominatif
{
    /** @return int jumlah usulan dikembalikan */
    public function jalankan(User $user, TahunAnggaran $tahun, ProgramInsentif $program, string $alasan): int
    {
        KonteksKabupaten::otorisasi($user, 'admin_kesra', 'buka-kunci-nominatif');

        if (trim($alasan) === '') {
            throw new DomainException('Alasan membuka kunci wajib diisi.');
        }

        $n = DB::transaction(function () use ($user, $tahun, $program, $alasan) {
            $daftar = DaftarNominatif::where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)->lockForUpdate()->first();

            if ($daftar === null || ! $daftar->terkunci) {
                throw new DomainException('Daftar nominatif program ini tidak sedang dikunci.');
            }

            $semua = Usulan::withoutGlobalScopes()->where('tahun_anggaran_id', $tahun->id)->where('program', $program->value);

            if ((clone $semua)->where('status', StatusUsulan::SkDitetapkan->value)->exists()) {
                throw new DomainException('SK sudah ditetapkan untuk sebagian usulan; kunci tidak dapat dibuka.');
            }

            $ubah = app(UbahStatusUsulan::class);
            $n = 0;

            foreach ((clone $semua)->where('status', StatusUsulan::Nominatif->value)->orderBy('id')->get() as $u) {
                $ubah->jalankan($u, StatusUsulan::DisetujuiMuiKabupaten, $user, 'Kunci nominatif dibuka: '.trim($alasan), true);
                $n++;
            }

            DrafSk::where('daftar_nominatif_id', $daftar->id)->update(['usang' => true]);
            $daftar->forceFill(['terkunci' => false, 'dikunci_oleh' => null, 'dikunci_pada' => null, 'validasi_massal_pada' => null])->save();
            app(CatatAudit::class)->jalankan('nominatif.buka_kunci', $daftar, null, ['program' => $program->value, 'alasan' => trim($alasan), 'jumlah' => $n], $user->getKey());

            return $n;
        });

        Pemberitahuan::kirim(
            Pemberitahuan::petugas(['admin_kesra']),
            'Kunci nominatif dibuka',
            "Daftar nominatif {$program->label()} {$tahun->tahun} dibuka kembali: {$n} usulan kembali ke Disetujui MUI Kabupaten. Alasan: ".trim($alasan),
            '/app/verifikasi-kabupaten/nominatif/'.$program->value,
        );

        return $n;
    }
}
