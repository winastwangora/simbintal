<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kecamatan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kemendagri', 12)->unique();
            $table->string('nama');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('desa_kelurahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kecamatan_id')->constrained('kecamatan');
            $table->string('kode_kemendagri', 16)->unique();
            $table->string('nama');
            $table->string('jenis', 12);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['kecamatan_id', 'aktif']);
        });

        Schema::create('tahun_anggaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->boolean('aktif')->default(false);
            // MD-02: unik 1 hanya saat aktif, NULL saat tidak; basis data sendiri menjamin satu tahun aktif.
            $table->unsignedTinyInteger('aktif_unik')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahun_anggaran');
        Schema::dropIfExists('desa_kelurahan');
        Schema::dropIfExists('kecamatan');
    }
};
