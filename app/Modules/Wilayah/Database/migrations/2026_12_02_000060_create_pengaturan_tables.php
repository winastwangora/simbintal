<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_kelurahan_id')->constrained('desa_kelurahan');
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->string('program', 24);
            // NULL = tidak dibatasi (O-08, Pemulasaran Jenazah).
            $table->unsignedSmallInteger('jumlah')->nullable();
            $table->unsignedSmallInteger('terpilih')->default(0);
            $table->timestamps();

            $table->unique(['desa_kelurahan_id', 'tahun_anggaran_id', 'program']);
            $table->index(['tahun_anggaran_id', 'program']);
        });

        Schema::create('nominal_insentif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->string('program', 24);
            $table->unsignedBigInteger('nominal'); // rupiah
            $table->timestamps();

            $table->unique(['tahun_anggaran_id', 'program']);
        });

        Schema::create('parameter_aturan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->string('program', 24);
            $table->string('kode_aturan', 10);
            $table->json('nilai')->nullable();
            $table->string('tindakan', 10);
            $table->timestamps();

            $table->unique(['tahun_anggaran_id', 'program', 'kode_aturan']);
        });

        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->string('program', 24);
            $table->string('tahap', 24);
            $table->dateTime('mulai');
            $table->dateTime('selesai');
            $table->timestamps();

            $table->unique(['tahun_anggaran_id', 'program', 'tahap']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal');
        Schema::dropIfExists('parameter_aturan');
        Schema::dropIfExists('nominal_insentif');
        Schema::dropIfExists('kuota');
    }
};
