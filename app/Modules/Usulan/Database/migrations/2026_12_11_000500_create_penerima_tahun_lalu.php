<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** BPMN 01.3: data penerima tahun lalu diimpor dengan templat baku; anomali dilaporkan sebelum data dimuat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impor_penerima', function (Blueprint $table) {
            $table->id();
            $table->string('nama_berkas');
            $table->string('path');
            $table->string('status', 20)->default('menunggu');
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('berhasil')->default(0);
            $table->json('anomali')->nullable();
            $table->string('pesan_galat', 500)->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('penerima_tahun_lalu', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->string('program', 30);
            $table->string('nik_hmac', 64);
            $table->string('nama');
            $table->foreignId('desa_kelurahan_id')->constrained('desa_kelurahan');
            $table->unsignedInteger('nominal')->nullable();
            $table->foreignId('impor_penerima_id')->nullable()->constrained('impor_penerima')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun', 'program', 'nik_hmac']);
            $table->index('nik_hmac');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerima_tahun_lalu');
        Schema::dropIfExists('impor_penerima');
    }
};
