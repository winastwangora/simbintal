<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Rancangan Basis Data: nomor usulan (mis. GN-2027-0001234) untuk cek status publik (W-03); diberikan saat usulan dikirim. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->string('nomor', 20)->nullable()->unique();
        });

        DB::table('usulan')->join('tahun_anggaran', 'tahun_anggaran.id', '=', 'usulan.tahun_anggaran_id')
            ->where('usulan.status', '!=', 'draf')->whereNull('usulan.nomor')
            ->select('usulan.id', 'usulan.program', 'tahun_anggaran.tahun')->orderBy('usulan.id')
            ->chunk(500, function ($baris) {
                foreach ($baris as $b) {
                    $awalan = $b->program === 'pemulasaran_jenazah' ? 'PJ' : 'GN';
                    DB::table('usulan')->where('id', $b->id)->update(['nomor' => sprintf('%s-%d-%07d', $awalan, $b->tahun, $b->id)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->dropUnique(['nomor']);
            $table->dropColumn('nomor');
        });
    }
};
