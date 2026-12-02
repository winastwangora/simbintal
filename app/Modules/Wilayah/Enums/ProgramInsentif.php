<?php

namespace App\Modules\Wilayah\Enums;

enum ProgramInsentif: string
{
    case GuruNgaji = 'guru_ngaji';
    case PemulasaranJenazah = 'pemulasaran_jenazah';

    public function label(): string
    {
        return match ($this) {
            self::GuruNgaji => 'Guru Ngaji',
            self::PemulasaranJenazah => 'Petugas Pemulasaran Jenazah',
        };
    }

    /** Kuota bawaan per desa/kelurahan; null = tidak dibatasi (O-08). */
    public function kuotaBawaan(): ?int
    {
        return match ($this) {
            self::GuruNgaji => 12,
            self::PemulasaranJenazah => null,
        };
    }

    /** @return array<string, string> */
    public static function opsi(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $p) => [$p->value => $p->label()])->all();
    }
}
