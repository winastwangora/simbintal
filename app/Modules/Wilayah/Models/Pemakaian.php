<?php

namespace App\Modules\Wilayah\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Memeriksa apakah sebuah wilayah dirujuk tabel lain (akun, usulan, kuota) sebelum boleh dihapus. */
class Pemakaian
{
    /** Tabel yang merujuk wilayah: [tabel => kolom FK] per jenis wilayah. */
    private const RUJUKAN = [
        'kecamatan' => [['usulan', 'kecamatan_id'], ['rekap_kecamatan', 'kecamatan_id']],
        'desa_kelurahan' => [['usulan', 'desa_kelurahan_id'], ['pemohon', 'desa_kelurahan_id'], ['kuota', 'desa_kelurahan_id']],
    ];

    public static function wilayahDipakai(string $jenis, mixed $id): bool
    {
        foreach (self::RUJUKAN[$jenis] ?? [] as [$tabel, $kolom]) {
            if (Schema::hasTable($tabel) && DB::table($tabel)->where($kolom, $id)->exists()) {
                return true;
            }
        }

        // Akun petugas: cakupan wilayah disimpan polimorfik di users (wilayah_type, wilayah_id).
        return Schema::hasColumn('users', 'wilayah_type')
            && DB::table('users')->where('wilayah_type', $jenis)->where('wilayah_id', $id)->exists();
    }
}
