<?php

namespace App\Modules\Akun\Support;

use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;

/** Label wilayah untuk tabel akun; satu kali muat per jenis agar daftar tidak memicu N+1. */
final class NamaWilayah
{
    /** @var array<string, array<int, string>> */
    private static array $cache = [];

    public static function untuk(?string $jenis, ?int $id): string
    {
        if ($jenis === null || $id === null) {
            return 'Kabupaten';
        }

        self::$cache[$jenis] ??= match ($jenis) {
            PeranPetugas::KECAMATAN => Kecamatan::pluck('nama', 'id')->map(fn ($n) => "Kec. {$n}")->all(),
            PeranPetugas::DESA => DesaKelurahan::with('kecamatan:id,nama')->get()
                ->mapWithKeys(fn (DesaKelurahan $d) => [$d->id => "{$d->nama} (Kec. {$d->kecamatan->nama})"])->all(),
            default => [],
        };

        return self::$cache[$jenis][$id] ?? 'Wilayah tidak ditemukan';
    }

    /** @return array<int, string> opsi pilihan untuk sebuah peran; kosong bila peran tingkat kabupaten. */
    public static function opsi(?string $peran): array
    {
        $jenis = PeranPetugas::WILAYAH[$peran ?? ''] ?? null;

        return match ($jenis) {
            PeranPetugas::KECAMATAN => Kecamatan::where('aktif', true)->orderBy('kode_kemendagri')->pluck('nama', 'id')->map(fn ($n) => "Kec. {$n}")->all(),
            PeranPetugas::DESA => DesaKelurahan::where('aktif', true)->with('kecamatan:id,nama')->orderBy('kode_kemendagri')->get()
                ->mapWithKeys(fn (DesaKelurahan $d) => [$d->id => "{$d->nama} (Kec. {$d->kecamatan->nama})"])->all(),
            default => [],
        };
    }

    public static function lupakan(): void
    {
        self::$cache = [];
    }
}
