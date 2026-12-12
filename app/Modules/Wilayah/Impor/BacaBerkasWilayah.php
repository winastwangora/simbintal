<?php

namespace App\Modules\Wilayah\Impor;

use DomainException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use Throwable;

/**
 * Membaca XLSX/CSV templat wilayah menjadi baris bernama kolom. Hanya lembar pertama, hanya nilai (tanpa
 * rumus/format). Kode dinormalkan ke angka saja sehingga "36.03.01" dan 360301 (sel angka Excel) sama.
 */
class BacaBerkasWilayah
{
    public const KOLOM_WAJIB = ['kode_kecamatan', 'nama_kecamatan', 'kode_desa', 'nama_desa'];

    public const KOLOM_OPSIONAL = ['jenis', 'latitude', 'longitude'];

    public const MAKS_BARIS = 5000;

    /**
     * @param  list<string>  $wajib
     * @param  list<string>  $opsional
     * @return list<array{baris: int, data: array<string, string>}>
     */
    public function baca(string $path, array $wajib = self::KOLOM_WAJIB, array $opsional = self::KOLOM_OPSIONAL): array
    {
        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            if ($reader instanceof Csv) {
                $reader->setInputEncoding(Csv::GUESS_ENCODING);
            }
            $lembar = $reader->load($path)->getSheet(0);
        } catch (Throwable) {
            throw new DomainException('Berkas tidak dapat dibaca. Gunakan templat XLSX atau CSV yang disediakan.');
        }

        $semua = $lembar->toArray(null, true, false, false);

        if ($semua === []) {
            throw new DomainException('Berkas kosong.');
        }

        $kepala = array_map(fn ($k) => strtolower(trim((string) $k)), array_shift($semua));
        $kurang = array_diff($wajib, $kepala);

        if ($kurang !== []) {
            throw new DomainException('Kolom wajib tidak ditemukan: '.implode(', ', $kurang).'.');
        }

        $hasil = [];

        foreach ($semua as $i => $sel) {
            $data = [];
            foreach ($kepala as $j => $nama) {
                if (in_array($nama, [...$wajib, ...$opsional], true)) {
                    $data[$nama] = $this->teks($sel[$j] ?? null);
                }
            }

            if (implode('', $data) === '') {
                continue; // baris kosong
            }

            $hasil[] = ['baris' => $i + 2, 'data' => $data];

            if (count($hasil) > self::MAKS_BARIS) {
                throw new DomainException('Berkas melebihi '.self::MAKS_BARIS.' baris.');
            }
        }

        return $hasil;
    }

    private function teks(mixed $nilai): string
    {
        if (is_float($nilai) && floor($nilai) === $nilai) {
            return number_format($nilai, 0, '', '');
        }

        return trim((string) $nilai);
    }

    public static function kode(string $nilai): string
    {
        return (string) preg_replace('/\D/', '', $nilai);
    }
}
