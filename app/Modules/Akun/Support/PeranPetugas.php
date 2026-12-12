<?php

namespace App\Modules\Akun\Support;

/** Peta peran petugas ke jenis cakupan wilayahnya (PRD 4). */
final class PeranPetugas
{
    public const KECAMATAN = 'kecamatan';

    public const DESA = 'desa_kelurahan';

    /** @var array<string, string|null> peran => jenis wilayah (null = tingkat kabupaten) */
    public const WILAYAH = [
        'operator_desa' => self::DESA,
        'kasi_kecamatan' => self::KECAMATAN,
        'camat' => self::KECAMATAN,
        'mui_kecamatan' => self::KECAMATAN,
        'admin_kesra' => null,
        'mui_kabupaten' => null,
        'pimpinan' => null,
    ];

    /** AUTH-03: peran yang wajib 2FA TOTP. */
    public const WAJIB_DUA_FAKTOR = ['admin_kesra', 'mui_kabupaten'];

    /** Hak akses tambahan R6 yang dapat diberikan langsung (PRD 4). */
    public const HAK_TAMBAHAN = ['kelola-akun', 'edit-konten', 'terbitkan-konten', 'lihat-audit'];

    /** @var array<string, string> */
    public const LABEL = [
        'operator_desa' => 'Operator Desa/Kelurahan',
        'kasi_kecamatan' => 'Kasi PMD Kecamatan',
        'camat' => 'Camat',
        'mui_kecamatan' => 'Ketua MUI Kecamatan',
        'admin_kesra' => 'Admin Kesra / Tim Verifikator',
        'mui_kabupaten' => 'MUI Kabupaten',
        'pimpinan' => 'Pimpinan',
    ];

    public static function label(string $peran): string
    {
        return self::LABEL[$peran] ?? $peran;
    }

    /** @return list<string> */
    public static function semua(): array
    {
        return array_keys(self::WILAYAH);
    }
}
