<?php

namespace App\Modules\Cadangan\Support;

use DomainException;

/**
 * Enkripsi berkas besar secara berpotongan dengan libsodium secretstream (XChaCha20-Poly1305):
 * format = header(24 byte) lalu [panjang 4 byte][potongan tersandi]...; potongan terakhir bertanda FINAL,
 * sehingga berkas yang terpotong atau dimodifikasi gagal didekripsi.
 */
final class EnkripsiBerkas
{
    private const POTONGAN = 1_048_576;

    public static function kunci(?string $base64): string
    {
        $kunci = $base64 === null || $base64 === '' ? false : base64_decode($base64, true);

        if ($kunci === false || strlen($kunci) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
            throw new DomainException('BACKUP_KEY belum diatur atau tidak valid (harus base64 dari 32 byte).');
        }

        return $kunci;
    }

    public static function enkripsi(string $sumber, string $tujuan, string $kunci): void
    {
        $masuk = fopen($sumber, 'rb');
        $keluar = fopen($tujuan, 'wb');
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($kunci);
        fwrite($keluar, $header);

        do {
            $data = (string) fread($masuk, self::POTONGAN);
            $akhir = feof($masuk);
            $sandi = sodium_crypto_secretstream_xchacha20poly1305_push($state, $data, '', $akhir ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
            fwrite($keluar, pack('N', strlen($sandi)).$sandi);
        } while (! $akhir);

        fclose($masuk);
        fclose($keluar);
    }

    public static function dekripsi(string $sumber, string $tujuan, string $kunci): void
    {
        $masuk = fopen($sumber, 'rb');
        $header = (string) fread($masuk, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);

        if (strlen($header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) {
            throw new DomainException('Berkas cadangan rusak (header).');
        }

        $keluar = fopen($tujuan, 'wb');
        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $kunci);
        $final = false;

        while (! feof($masuk)) {
            $panjang = fread($masuk, 4);

            if ($panjang === false || $panjang === '') {
                break;
            }

            if (strlen($panjang) !== 4) {
                throw new DomainException('Berkas cadangan rusak (potongan).');
            }

            $n = unpack('N', $panjang)[1];
            $sandi = (string) fread($masuk, $n);
            $hasil = strlen($sandi) === $n ? sodium_crypto_secretstream_xchacha20poly1305_pull($state, $sandi) : false;

            if ($hasil === false) {
                throw new DomainException('Berkas cadangan rusak atau kunci salah.');
            }

            fwrite($keluar, $hasil[0]);
            $final = $hasil[1] === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
        }

        fclose($masuk);
        fclose($keluar);

        if (! $final) {
            throw new DomainException('Berkas cadangan terpotong.');
        }
    }
}
