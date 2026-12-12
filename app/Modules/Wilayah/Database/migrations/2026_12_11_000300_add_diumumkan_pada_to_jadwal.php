<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Penanda pemberitahuan "periode dibuka" sudah dikirim untuk jadwal ini; dikosongkan lagi bila waktu mulai diubah. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal', function (Blueprint $table) {
            $table->timestamp('diumumkan_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jadwal', function (Blueprint $table) {
            $table->dropColumn('diumumkan_pada');
        });
    }
};
