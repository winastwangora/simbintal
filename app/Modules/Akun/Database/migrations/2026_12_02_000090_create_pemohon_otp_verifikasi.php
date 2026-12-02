<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemohon', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->unique()->constrained('users');
            $table->text('nik');                         // terenkripsi (SEC-03)
            $table->string('nik_hmac', 64)->unique();    // keunikan dan pencarian (VAL-P2)
            $table->text('kk')->nullable();
            $table->string('kk_hmac', 64)->nullable()->index();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat')->nullable();
            $table->foreignId('desa_kelurahan_id')->constrained('desa_kelurahan');
            $table->string('program', 24);               // program yang dituju saat mendaftar
            $table->text('rekening_bjb')->nullable();
            $table->text('npwp')->nullable();
            $table->string('ktp_path')->nullable();      // disk private
            $table->timestamps();

            $table->index(['desa_kelurahan_id']);
        });

        Schema::create('otp', function (Blueprint $table) {
            $table->id();
            $table->string('tujuan_hmac', 64)->index();
            $table->string('kanal', 12);
            $table->string('kode_hash');
            $table->timestamp('kedaluwarsa_pada');
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->timestamps();
        });

        Schema::create('verifikasi_akun', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('keputusan', 24);
            $table->text('catatan')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_akun');
        Schema::dropIfExists('otp');
        Schema::dropIfExists('pemohon');
    }
};
