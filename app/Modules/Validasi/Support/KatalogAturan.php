<?php

namespace App\Modules\Validasi\Support;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TindakanAturan;

/**
 * Daftar kode aturan VAL-01 sampai VAL-09 dan tindakan bawaannya (PRD 9, MD-04, VAL-P1).
 *
 * Deskripsi hanya memuat apa yang tertulis di PRD. VAL-06 dan VAL-09 tidak dirinci di PRD; tindakan bawaannya
 * 'tandai' (paling longgar) sebagai USULAN sampai ketentuan PSRD dipastikan. Semua dapat diubah Admin Kesra
 * per program per tahun anggaran tanpa mengubah kode.
 */
final class KatalogAturan
{
    /** @var array<string, array{nama: string, bawaan: TindakanAturan, bawaan_pj?: TindakanAturan}> */
    private const ATURAN = [
        'VAL-01' => ['nama' => 'Format NIK: 16 digit, awalan 3603, kode kecamatan sesuai pengusul', 'bawaan' => TindakanAturan::Blokir],
        'VAL-02' => ['nama' => 'NIK tidak ganda dalam tahun anggaran (lintas program)', 'bawaan' => TindakanAturan::Blokir],
        'VAL-03' => ['nama' => 'NIK tidak merangkap program dalam tahun anggaran', 'bawaan' => TindakanAturan::Blokir],
        'VAL-04' => ['nama' => 'Kartu Keluarga tidak ganda pada program dan tahun anggaran yang sama', 'bawaan' => TindakanAturan::Blokir, 'bawaan_pj' => TindakanAturan::Tandai],
        'VAL-05' => ['nama' => 'Kuota desa/kelurahan (input hanya menandai, pemilihan desa menegakkan)', 'bawaan' => TindakanAturan::Tandai],
        'VAL-06' => ['nama' => 'Aturan VAL-06 (sesuai PSRD)', 'bawaan' => TindakanAturan::Tandai],
        'VAL-07' => ['nama' => 'Pernyataan elektronik tercatat (diperiksa verifikator)', 'bawaan' => TindakanAturan::Tandai],
        'VAL-08' => ['nama' => 'Pernyataan elektronik tercatat (diperiksa verifikator)', 'bawaan' => TindakanAturan::Tandai],
        'VAL-09' => ['nama' => 'Aturan VAL-09 (sesuai PSRD)', 'bawaan' => TindakanAturan::Tandai],
    ];

    /** @return list<string> */
    public static function kode(): array
    {
        return array_keys(self::ATURAN);
    }

    public static function ada(string $kode): bool
    {
        return isset(self::ATURAN[$kode]);
    }

    public static function nama(string $kode): string
    {
        return self::ATURAN[$kode]['nama'] ?? $kode;
    }

    public static function tindakanBawaan(string $kode, ProgramInsentif $program): TindakanAturan
    {
        $a = self::ATURAN[$kode] ?? null;

        if ($a === null) {
            return TindakanAturan::Tandai;
        }

        return $program === ProgramInsentif::PemulasaranJenazah ? ($a['bawaan_pj'] ?? $a['bawaan']) : $a['bawaan'];
    }

    /** @return array<string, string> */
    public static function opsi(): array
    {
        return collect(self::ATURAN)->mapWithKeys(fn (array $a, string $k) => [$k => "{$k}: {$a['nama']}"])->all();
    }
}
