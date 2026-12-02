<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Akun yang dibuat sebelum kolom ulid ada tidak memiliki ulid, padahal ulid adalah kunci rute akun
 * (tautan ubah di panel). Isi semuanya agar tidak ada akun yang membuat halaman daftar galat.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNull('ulid')->orderBy('id')->select('id')->chunkById(500, function ($baris) {
            foreach ($baris as $b) {
                DB::table('users')->where('id', $b->id)->update(['ulid' => (string) Str::ulid()]);
            }
        });
    }

    public function down(): void
    {
        // Tidak dibalik: mengosongkan ulid akan merusak tautan yang sudah dibuat.
    }
};
