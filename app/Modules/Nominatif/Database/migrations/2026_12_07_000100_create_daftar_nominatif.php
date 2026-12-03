<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daftar_nominatif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->string('program', 24);
            $table->boolean('terkunci')->default(false);
            $table->foreignId('dikunci_oleh')->nullable()->constrained('users');
            $table->dateTime('dikunci_pada')->nullable();
            $table->dateTime('validasi_massal_pada')->nullable();
            $table->timestamps();

            $table->unique(['tahun_anggaran_id', 'program']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daftar_nominatif');
    }
};
