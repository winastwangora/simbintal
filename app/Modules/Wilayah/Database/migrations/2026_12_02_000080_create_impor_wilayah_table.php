<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impor_wilayah', function (Blueprint $table) {
            $table->id();
            $table->string('nama_berkas');
            $table->string('path');
            $table->string('status', 12)->default('menunggu'); // menunggu | diproses | selesai | gagal
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('berhasil')->default(0);
            $table->unsignedInteger('kecamatan_baru')->default(0);
            $table->unsignedInteger('desa_baru')->default(0);
            $table->unsignedInteger('diperbarui')->default(0);
            $table->json('anomali')->nullable();
            $table->text('pesan_galat')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impor_wilayah');
    }
};
