<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ekspor_laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('tahun_anggaran_id')->constrained('tahun_anggaran');
            $table->string('program', 24)->nullable();
            $table->string('format', 4);
            $table->string('status', 12)->default('menunggu');
            $table->unsignedInteger('jumlah')->nullable();
            $table->string('path')->nullable();
            $table->string('pesan_galat', 300)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ekspor_laporan');
    }
};
