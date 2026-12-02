<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->ulid('ulid')->nullable()->unique();
            $table->string('no_ponsel', 20)->nullable()->unique();
            $table->string('status', 24)->default('aktif')->index();
            // Cakupan wilayah: 'kecamatan' | 'desa_kelurahan' | NULL (tingkat kabupaten atau pemohon).
            $table->string('wilayah_type', 20)->nullable();
            $table->unsignedBigInteger('wilayah_id')->nullable();
            $table->timestamp('last_login_at')->nullable();

            $table->index(['wilayah_type', 'wilayah_id']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['wilayah_type', 'wilayah_id']);
            $table->dropColumn(['ulid', 'no_ponsel', 'status', 'wilayah_type', 'wilayah_id', 'last_login_at']);
        });
    }
};
