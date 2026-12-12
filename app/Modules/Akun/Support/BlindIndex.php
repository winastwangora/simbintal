<?php

namespace App\Modules\Akun\Support;

use RuntimeException;

/**
 * VAL-P2: HMAC-SHA256 untuk pencarian dan keunikan data pribadi terenkripsi. Nilai dinormalkan lebih dulu
 * sehingga penulisan berbeda (spasi, titik, huruf besar) menghasilkan indeks yang sama.
 */
final class BlindIndex
{
    public static function hash(string $nilai): string
    {
        $kunci = config('simbintal.blind_index_key');

        if (! is_string($kunci) || $kunci === '') {
            throw new RuntimeException('BLIND_INDEX_KEY belum diatur. Lihat .env.example.');
        }

        return hash_hmac('sha256', $nilai, $kunci);
    }

    public static function nik(string $nik): string
    {
        return self::hash(self::angka($nik));
    }

    public static function kk(string $kk): string
    {
        return self::hash(self::angka($kk));
    }

    public static function surel(string $surel): string
    {
        return self::hash(strtolower(trim($surel)));
    }

    public static function ponsel(string $ponsel): string
    {
        return self::hash(self::normalPonsel($ponsel));
    }

    public static function angka(string $nilai): string
    {
        return (string) preg_replace('/\D/', '', $nilai);
    }

    /** 62812... dan +62812... menjadi 0812...; selain itu hanya angka. */
    public static function normalPonsel(string $ponsel): string
    {
        $angka = self::angka($ponsel);

        return str_starts_with($angka, '62') ? '0'.substr($angka, 2) : $angka;
    }
}
