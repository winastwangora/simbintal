<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('nama');
            $table->string('alt');
            $table->string('disk', 20)->default('public');
            $table->unsignedInteger('lebar');
            $table->unsignedInteger('tinggi');
            $table->unsignedBigInteger('ukuran_asli');
            $table->json('varian');
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
