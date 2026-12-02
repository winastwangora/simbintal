<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konten', function (Blueprint $table) {
            $table->foreignId('gambar_utama_id')->nullable()->constrained('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('konten', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gambar_utama_id');
        });
    }
};
