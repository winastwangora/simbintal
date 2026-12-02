<?php

namespace App\Modules\Wilayah\Support;

/**
 * Pasang pada model yang datanya terikat wilayah. Model mendefinisikan kolomnya lewat
 * `wilayahKolom()`: ['kecamatan' => 'kecamatan_id', 'desa' => 'desa_kelurahan_id', 'pemohon' => 'pengguna_id'].
 */
trait DibatasiWilayah
{
    protected static function bootDibatasiWilayah(): void
    {
        $kolom = static::wilayahKolom();

        static::addGlobalScope(new WilayahScope($kolom['kecamatan'] ?? null, $kolom['desa'] ?? null, $kolom['pemohon'] ?? null));
    }

    /** @return array{kecamatan?: string, desa?: string, pemohon?: string} */
    abstract protected static function wilayahKolom(): array;
}
