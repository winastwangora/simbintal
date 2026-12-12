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

    public function namaSingkat(): string
    {
        return match ($this) {
            self::Pendaftaran => 'Pendaftaran',
            self::VerifikasiDesa => 'Verifikasi desa',
            self::VerifikasiKecamatan => 'Verifikasi kecamatan',
            self::ValidasiKabupaten => 'Validasi kabupaten',
            self::Klarifikasi => 'Masa klarifikasi',
        };
    }

    /**
     * Tahap yang batas akhirnya harus lebih dulu (Rancangan Basis Data ck_jadwal_urut: tutup pendaftaran <= batas desa
     * <= batas kecamatan <= akhir klarifikasi; batas kabupaten juga setelah batas kecamatan).
     *
     * @return list<self>
     */
    public function sebelumnya(): array
    {
        return match ($this) {
            self::Pendaftaran => [],
            self::VerifikasiDesa => [self::Pendaftaran],
            self::VerifikasiKecamatan => [self::Pendaftaran, self::VerifikasiDesa],
            self::ValidasiKabupaten, self::Klarifikasi => [self::Pendaftaran, self::VerifikasiDesa, self::VerifikasiKecamatan],
        };
    }

    /** @return array<string, string> */
    public static function opsi(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
