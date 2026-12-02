<?php

namespace App\Modules\Konten\Actions;

use App\Modules\Konten\Models\Media;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Pustaka media (CMS-03, CMS-05): semua gambar dikodekan ulang ke WebP (membuang EXIF dan muatan
 * tersembunyi) dalam beberapa lebar untuk srcset. Berkas asli tidak disimpan.
 */
class UnggahMedia
{
    public function jalankan(string $isi, string $namaAsli, string $alt, ?int $penggunaId = null): Media
    {
        $konfig = config('simbintal.media');

        if (trim($alt) === '') {
            throw new DomainException('Teks alternatif gambar wajib diisi.');
        }

        if (strlen($isi) > $konfig['maks_ukuran_kb'] * 1024) {
            throw new DomainException('Ukuran gambar melebihi '.($konfig['maks_ukuran_kb'] / 1024).' MB.');
        }

        // Jenis ditentukan dari isi berkas, bukan ekstensi atau header klien (SEC-05).
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi);

        if (! in_array($mime, $konfig['mime_diizinkan'], true)) {
            throw new DomainException('Jenis berkas tidak didukung. Gunakan JPEG, PNG, atau WebP.');
        }

        $ukuran = @getimagesizefromstring($isi);

        if ($ukuran === false) {
            throw new DomainException('Berkas gambar rusak atau tidak dapat dibaca.');
        }

        if ($konfig['maks_piksel'] < $ukuran[0] * $ukuran[1]) {
            throw new DomainException('Resolusi gambar terlalu besar. Perkecil gambar sebelum mengunggah.');
        }

        $manager = new ImageManager(new Driver);

        try {
            $sumber = $manager->read($isi)->orient();
        } catch (Throwable) {
            throw new DomainException('Berkas gambar rusak atau tidak dapat dibaca.');
        }

        $lebarAsli = $sumber->width();
        $tinggiAsli = $sumber->height();
        $ulid = (string) Str::ulid();
        $disk = Storage::disk($konfig['disk']);

        $lebarKonfig = array_map(intval(...), array_values((array) $konfig['lebar']));

        $lebar = collect($lebarKonfig)
            ->filter(fn (int $w) => $w < $lebarAsli)
            ->push(min($lebarAsli, max($lebarKonfig)))
            ->unique()
            ->sort()
            ->values();

        try {
            $varian = $lebar->map(function (int $w) use ($manager, $isi, $konfig, $disk, $ulid): array {
                $gambar = $manager->read($isi)->orient()->scaleDown(width: $w);
                $path = "media/{$ulid}/{$w}.webp";
                $disk->put($path, $gambar->toWebp(quality: $konfig['kualitas'])->toString());

                return ['lebar' => $gambar->width(), 'tinggi' => $gambar->height(), 'path' => $path];
            })->all();

            return DB::transaction(fn () => Media::create([
                'ulid' => $ulid,
                'nama' => Str::limit(pathinfo($namaAsli, PATHINFO_FILENAME), 200, ''),
                'alt' => $alt,
                'disk' => $konfig['disk'],
                'lebar' => $lebarAsli,
                'tinggi' => $tinggiAsli,
                'ukuran_asli' => strlen($isi),
                'varian' => $varian,
                'dibuat_oleh' => $penggunaId,
            ]));
        } catch (Throwable $e) {
            $disk->deleteDirectory("media/{$ulid}");

            throw $e;
        }
    }
}
