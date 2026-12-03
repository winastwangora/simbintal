<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_pengantar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_kelurahan_id')->constrained('desa_kelurahan');
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->string('program', 24);
            $table->string('path_draf')->nullable();
            $table->string('path_ttd')->nullable();
            // Sidik daftar usulan terpilih saat draf dibuat dan saat versi bertanda tangan diunggah.
            $table->string('sidik_draf', 64)->nullable();
            $table->string('sidik_ttd', 64)->nullable();
            $table->dateTime('diajukan_pada')->nullable();
            $table->timestamps();

            $table->unique(['desa_kelurahan_id', 'tahun_anggaran_id', 'program'], 'surat_pengantar_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_pengantar');
    }
};
