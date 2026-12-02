<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konten', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('tipe', 20)->index();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->text('ringkasan')->nullable();
            $table->longText('isi')->nullable();
            $table->string('status', 20)->default('draf')->index();
            $table->timestamp('terbit_pada')->nullable()->index();
            $table->string('alasan_turun')->nullable();
            $table->unsignedBigInteger('penulis_id')->nullable();
            $table->unsignedBigInteger('peninjau_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE konten ADD FULLTEXT konten_cari (judul, isi)');
        }

        Schema::create('konten_versi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('konten_id')->constrained('konten')->cascadeOnDelete();
            $table->string('judul');
            $table->longText('isi')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('menu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('menu')->cascadeOnDelete();
            $table->string('label');
            $table->string('url');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu');
        Schema::dropIfExists('konten_versi');
        Schema::dropIfExists('konten');
    }
};
