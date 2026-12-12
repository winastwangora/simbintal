<?php

namespace App\Modules\Akun\Actions;

use DomainException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * REG-05, SEC-05: foto KTP-el diperiksa dari isinya (bukan ekstensi), dikodekan ulang ke JPEG sisi terpanjang
 * 1.600 px (EXIF dan metadata terbuang), dan disimpan di disk privat dengan nama ULID.
 */
class SimpanBerkasKtp
{
    public const MAKS_BYTE = 5 * 1024 * 1024;

    public const MAKS_PIKSEL = 25_000_000;

    public const FOLDER = 'berkas-akun/ktp';

    /** Foto pendaftaran yang belum jadi akun, agar tidak diunggah ulang saat isian lain galat (feedback QA No. 3). */
    public const FOLDER_SEMENTARA = 'berkas-akun/ktp-sementara';

    /** @return string jalur relatif di disk private */
    public function jalankan(string $isi, string $folder = self::FOLDER): string
    {
        if ($isi === '' || strlen($isi) > self::MAKS_BYTE) {
            throw new DomainException('Foto KTP harus berukuran maksimal 5 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi);

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new DomainException('Foto KTP harus berupa gambar JPEG, PNG, atau WebP.');
        }

        $ukuran = @getimagesizefromstring($isi);

        if ($ukuran === false || $ukuran[0] * $ukuran[1] > self::MAKS_PIKSEL) {
            throw new DomainException('Foto KTP rusak atau resolusinya terlalu besar.');
        }

        try {
            $gambar = (new ImageManager(new Driver))->read($isi)->orient()->scaleDown(width: 1600, height: 1600);
            $jpeg = $gambar->toJpeg(quality: 82)->toString();
        } catch (Throwable) {
            throw new DomainException('Foto KTP tidak dapat dibaca. Coba foto ulang.');
        }

        $path = $folder.'/'.Str::ulid().'.jpg';
        Storage::disk('private')->put($path, $jpeg);

        return $path;
    }
}
