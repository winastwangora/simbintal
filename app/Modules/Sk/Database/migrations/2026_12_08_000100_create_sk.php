<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('templat_sk', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_sk', 24);
            $table->string('format', 4);
            $table->unsignedInteger('versi');
            $table->string('path');
            $table->boolean('aktif')->default(true);
            $table->foreignId('diunggah_oleh')->constrained('users');
            $table->timestamps();

            $table->unique(['jenis_sk', 'format', 'versi']);
        });

        Schema::create('draf_sk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daftar_nominatif_id')->constrained('daftar_nominatif');
            $table->string('jenis_sk', 24);
            $table->unsignedInteger('versi');
            $table->string('nomor_sk', 100);
            $table->string('status', 12)->default('menunggu');
            $table->string('pesan_galat', 300)->nullable();
            $table->string('path_docx')->nullable();
            $table->string('path_xlsx')->nullable();
            $table->string('path_pdf')->nullable();
            $table->boolean('usang')->default(false);
            $table->string('path_sk_ttd')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->timestamps();

            $table->unique(['daftar_nominatif_id', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draf_sk');
        Schema::dropIfExists('templat_sk');
    }
};
