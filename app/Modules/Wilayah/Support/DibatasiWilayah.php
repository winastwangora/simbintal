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
        /** @var array<string, string> $kolom */
        $kolom = static::wilayahKolom();

        static::addGlobalScope(new WilayahScope($kolom['kecamatan'] ?? null, $kolom['desa'] ?? null, $kolom['pemohon'] ?? null));
    }

    /** @return array<string, string> kunci: kecamatan, desa, pemohon (opsional) */
    abstract protected static function wilayahKolom(): array;
}
