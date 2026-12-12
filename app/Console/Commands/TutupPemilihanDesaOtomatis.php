<?php

namespace App\Console\Commands;

use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Actions\TutupPemilihanDesa;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use Illuminate\Console\Command;

/** VDS-04 [USULAN]: setelah batas akhir desa, usulan yang tidak terpilih menjadi tidak_diajukan. */
class TutupPemilihanDesaOtomatis extends Command
{
    protected $signature = 'usulan:tutup-pemilihan-desa';

    protected $description = 'Menutup pemilihan desa/kelurahan yang batas akhirnya sudah lewat';

    public function handle(TutupPemilihanDesa $tutup): int
    {
        $total = 0;

        foreach (Jadwal::where('tahap', TahapJadwal::VerifikasiDesa->value)->where('selesai', '<', now())->get() as $j) {
            $desa = Usulan::withoutGlobalScopes()->where('tahun_anggaran_id', $j->tahun_anggaran_id)->where('program', $j->program->value)
                ->where(fn ($q) => $q->where(fn ($w) => $w->where('status', 'dikirim')->where('terpilih_desa', false))
                    ->orWhere(fn ($w) => $w->where('status', 'perlu_revisi')->where('kembali_ke_jenjang', 'dikirim')))
                ->distinct()->pluck('desa_kelurahan_id');

            foreach ($desa as $desaId) {
                $total += $tutup->jalankan((int) $desaId, $j->tahun_anggaran_id, ProgramInsentif::from($j->program->value), null);
            }
        }

        $this->info("{$total} usulan ditutup.");

        return self::SUCCESS;
    }
}
