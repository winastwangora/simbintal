<?php

namespace Database\Seeders;

use App\Modules\Wilayah\Enums\JenisWilayah;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Illuminate\Database\Seeder;

/**
 * Data wilayah SINTETIS untuk pengembangan, demo, dan staging (SEC-10): 29 kecamatan, 274 desa/kelurahan
 * (246 desa + 28 kelurahan). Nama dan kode hanya meniru format Kemendagri; bukan data resmi. Data resmi
 * dimuat lewat impor XLSX di panel (MD-05).
 */
class WilayahDemoSeeder extends Seeder
{
    public const KECAMATAN = 29;

    public const DESA_KELURAHAN = 274;

    public function run(): void
    {
        $dasar = intdiv(self::DESA_KELURAHAN, self::KECAMATAN);
        $sisa = self::DESA_KELURAHAN % self::KECAMATAN;
        $urut = 0;

        for ($k = 1; $k <= self::KECAMATAN; $k++) {
            $kode = sprintf('3603%02d', $k);
            $kecamatan = Kecamatan::updateOrCreate(['kode_kemendagri' => $kode], ['nama' => sprintf('Kecamatan Demo %02d', $k), 'aktif' => true]);

            $jumlah = $dasar + ($k <= $sisa ? 1 : 0);

            for ($d = 1; $d <= $jumlah; $d++, $urut++) {
                // Setiap desa/kelurahan ke-10 (28 dari 274) berjenis kelurahan.
                $kelurahan = $urut % 10 === 0;

                DesaKelurahan::updateOrCreate(
                    ['kode_kemendagri' => $kode.sprintf('%04d', ($kelurahan ? 1000 : 2000) + $d)],
                    [
                        'kecamatan_id' => $kecamatan->id,
                        'nama' => sprintf('%s Demo %03d', $kelurahan ? 'Kelurahan' : 'Desa', $urut + 1),
                        'jenis' => $kelurahan ? JenisWilayah::Kelurahan : JenisWilayah::Desa,
                        'aktif' => true,
                    ],
                );
            }
        }

        TahunAnggaran::firstOrCreate(['tahun' => 2026], ['aktif' => true]);
    }
}
