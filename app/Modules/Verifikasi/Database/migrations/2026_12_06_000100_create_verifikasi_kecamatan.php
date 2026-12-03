<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keputusan_verifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan')->cascadeOnDelete();
            $table->string('jenjang', 24);
            $table->foreignId('user_id')->constrained('users');
            $table->string('keputusan', 24);
            $table->text('catatan')->nullable();
            // Rekomendasi lama tidak berlaku lagi setelah usulan kembali masuk ke tahap rekomendasi.
            $table->boolean('berlaku')->default(true);
            $table->timestamp('created_at')->nullable();

            $table->index(['usulan_id', 'jenjang']);
        });

        Schema::create('rekap_kecamatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kecamatan_id')->constrained('kecamatan');
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->string('program', 24);
            $table->string('status', 12)->default('terbuka');
            $table->foreignId('ditutup_oleh')->nullable()->constrained('users');
            $table->dateTime('ditutup_pada')->nullable();
            $table->timestamps();

            $table->unique(['kecamatan_id', 'tahun_anggaran_id', 'program'], 'rekap_kecamatan_unik');
        });

        Schema::create('berita_acara', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekap_kecamatan_id')->constrained('rekap_kecamatan')->cascadeOnDelete();
            $table->string('path_draf')->nullable();
            $table->string('path_ttd')->nullable();
            $table->string('sidik_draf', 64)->nullable();
            $table->string('sidik_ttd', 64)->nullable();
            $table->timestamps();

            $table->unique('rekap_kecamatan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_acara');
        Schema::dropIfExists('rekap_kecamatan');
        Schema::dropIfExists('keputusan_verifikasi');
    }
};
