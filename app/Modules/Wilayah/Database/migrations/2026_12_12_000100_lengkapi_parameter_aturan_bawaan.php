<?php

use App\Modules\Validasi\Support\KatalogAturan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $sekarang = now();

        foreach (DB::table('tahun_anggaran')->pluck('id') as $tahunId) {
            foreach (ProgramInsentif::cases() as $program) {
                $ada = DB::table('parameter_aturan')->where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->pluck('kode_aturan')->all();

                foreach (KatalogAturan::kode() as $kode) {
                    if (in_array($kode, $ada, true)) {
                        continue;
                    }

                    $nilai = KatalogAturan::nilaiBawaan($kode);
                    DB::table('parameter_aturan')->insert([
                        'tahun_anggaran_id' => $tahunId,
                        'program' => $program->value,
                        'kode_aturan' => $kode,
                        'tindakan' => KatalogAturan::tindakanBawaan($kode, $program)->value,
                        'nilai' => $nilai === null ? null : json_encode($nilai),
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ]);
                }

                cache()->forget("parameter_aturan:{$tahunId}:{$program->value}");
            }
        }
    }

    public function down(): void {}
};
