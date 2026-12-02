<?php

namespace App\Modules\Wilayah\Enums;

/** Tahap yang dijadwalkan (MD-07). Di luar jadwal, aksi terkait ditolak di server. */
enum TahapJadwal: string
{
    case Pendaftaran = 'pendaftaran';
    case VerifikasiDesa = 'verifikasi_desa';
    case VerifikasiKecamatan = 'verifikasi_kecamatan';
    case ValidasiKabupaten = 'validasi_kabupaten';
    case Klarifikasi = 'klarifikasi';

    public function label(): string
    {
        return match ($this) {
            self::Pendaftaran => 'Pendaftaran',
            self::VerifikasiDesa => 'Verifikasi desa/kelurahan (batas akhir desa)',
            self::VerifikasiKecamatan => 'Verifikasi kecamatan (batas akhir kecamatan)',
            self::ValidasiKabupaten => 'Validasi kabupaten (batas akhir kabupaten)',
            self::Klarifikasi => 'Masa klarifikasi',
        };
    }

    /** @return array<string, string> */
    public static function opsi(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
