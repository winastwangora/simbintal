<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_validasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_id')->constrained('usulan')->cascadeOnDelete();
            $table->string('kode_aturan', 10);
            $table->string('tahap', 10);
            $table->string('hasil', 16);
            $table->string('tindakan', 10);
            $table->string('pesan', 300);
            $table->dateTime('dijalankan_pada');
            $table->timestamps();

            $table->unique(['usulan_id', 'kode_aturan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_validasi');
    }
};
