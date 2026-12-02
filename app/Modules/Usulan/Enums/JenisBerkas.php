<?php

namespace App\Modules\Usulan\Enums;

/** REG-04 sampai REG-07: lima berkas wajib. */
enum JenisBerkas: string
{
    case Ktp = 'ktp';
    case PasFoto = 'pas_foto';
    case SuratKeterangan = 'surat_keterangan';
    case BukuTabungan = 'buku_tabungan';
    case Npwp = 'npwp';

    public function label(): string
    {
        return match ($this) {
            self::Ktp => 'KTP-el',
            self::PasFoto => 'Pas foto 3x4',
            self::SuratKeterangan => 'Surat keterangan Kepala Desa/Lurah',
            self::BukuTabungan => 'Buku tabungan Bank BJB',
            self::Npwp => 'NPWP',
        };
    }
}
