<?php

namespace App\Modules\Validasi\Support;

/** Hasil mentah satu aturan sebelum tindakan dari parameter diterapkan. */
final readonly class HasilAturan
{
    public const LOLOS = 'lolos';

    public const GAGAL = 'gagal';

    public const PERLU_MANUSIA = 'perlu_manusia';

    private function __construct(public string $hasil, public string $pesan) {}

    public static function lolos(string $pesan = 'Memenuhi syarat.'): self
    {
        return new self(self::LOLOS, $pesan);
    }

    public static function gagal(string $pesan): self
    {
        return new self(self::GAGAL, $pesan);
    }

    public static function perluManusia(string $pesan): self
    {
        return new self(self::PERLU_MANUSIA, $pesan);
    }
}
