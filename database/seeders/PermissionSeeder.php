<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Role dan permission PRD bagian 4 dan 4.1; aman dijalankan berulang. */
class PermissionSeeder extends Seeder
{
    public const PERMISSION = [
        // Akun
        'kelola-akun', 'verifikasi-akun-pemohon', 'lihat-audit',
        // Master data
        'lihat-master', 'kelola-master', 'kelola-parameter',
        // Konten
        'edit-konten', 'terbitkan-konten',
        // Usulan
        'buat-usulan', 'kirim-usulan', 'lihat-usulan',
        // Verifikasi
        'verifikasi-desa', 'verifikasi-kecamatan', 'rekomendasi-camat', 'rekomendasi-mui-kecamatan', 'kelola-rekap-kecamatan',
        // Kabupaten
        'validasi-kabupaten', 'setujui-mui-kabupaten', 'kunci-nominatif', 'buka-kunci-nominatif',
        // SK
        'kelola-draf-sk', 'unggah-sk',
        // Laporan
        'lihat-laporan', 'ekspor-data', 'lihat-dasbor-pimpinan',
    ];

    /** @var array<string, list<string>> */
    public const ROLE = [
        'pemohon' => ['buat-usulan', 'kirim-usulan', 'lihat-usulan'],
        // REG-03: operator desa tidak diberi buat-usulan.
        'operator_desa' => ['lihat-usulan', 'verifikasi-desa', 'verifikasi-akun-pemohon', 'lihat-laporan'],
        'kasi_kecamatan' => ['lihat-usulan', 'verifikasi-kecamatan', 'kelola-rekap-kecamatan', 'lihat-laporan'],
        'camat' => ['lihat-usulan', 'rekomendasi-camat', 'lihat-laporan'],
        'mui_kecamatan' => ['lihat-usulan', 'rekomendasi-mui-kecamatan', 'lihat-laporan'],
        'admin_kesra' => [
            'lihat-master', 'kelola-master', 'kelola-parameter', 'lihat-usulan',
            'validasi-kabupaten', 'kunci-nominatif', 'buka-kunci-nominatif',
            'kelola-draf-sk', 'unggah-sk', 'lihat-laporan', 'ekspor-data',
            // Hak akses tambahan R6 (permission langsung pada pengguna dapat dicabut terpisah).
            'kelola-akun', 'edit-konten', 'terbitkan-konten', 'lihat-audit',
        ],
        'mui_kabupaten' => ['lihat-usulan', 'setujui-mui-kabupaten', 'lihat-laporan'],
        'pimpinan' => ['lihat-usulan', 'lihat-laporan', 'lihat-dasbor-pimpinan'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSION as $nama) {
            Permission::findOrCreate($nama, 'web');
        }

        foreach (self::ROLE as $nama => $izin) {
            Role::findOrCreate($nama, 'web')->syncPermissions($izin);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
