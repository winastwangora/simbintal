<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('pemohon_id')->constrained('pemohon');
            // Kolom bantu agar WilayahScope (sisi pemohon) membandingkan dengan pengguna login.
            $table->foreignId('user_id')->constrained('users');
            $table->string('program', 30);
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->foreignId('desa_kelurahan_id')->constrained('desa_kelurahan');
            $table->foreignId('kecamatan_id')->constrained('kecamatan');
            $table->string('status', 40)->default('draf');
            $table->string('kembali_ke_jenjang', 40)->nullable();
            $table->json('data_program')->nullable();
            $table->boolean('terpilih_desa')->default(false);
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tahun_anggaran_id']);
            $table->index(['tahun_anggaran_id', 'program', 'status']);
            $table->index(['desa_kelurahan_id', 'status']);
            $table->index(['kecamatan_id', 'status']);
        });

        // VAL-02, VAL-03: satu NIK satu usulan per tahun anggaran lintas program; dijaga basis data.
        Schema::create('usulan_nik_unik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan')->cascadeOnDelete();
            $table->string('nik_hmac', 64);
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->timestamps();

            $table->unique(['nik_hmac', 'tahun_anggaran_id']);
        });

        Schema::create('berkas', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('usulan_id')->constrained('usulan')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->string('path');
            $table->string('mime', 60);
            $table->unsignedInteger('ukuran');
            $table->string('sha256', 64);
            $table->timestamps();

            $table->unique(['usulan_id', 'jenis']);
        });

        Schema::create('pernyataan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->string('versi_teks', 20);
            $table->timestamp('disetujui_pada');
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->unique(['usulan_id', 'jenis', 'versi_teks']);
        });

        Schema::create('riwayat_status_usulan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan')->cascadeOnDelete();
            $table->string('dari', 40)->nullable();
            $table->string('ke', 40);
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('usulan_id');
        });
    }

    public function down(): void
    {
        foreach (['riwayat_status_usulan', 'pernyataan', 'berkas', 'usulan_nik_unik', 'usulan'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
