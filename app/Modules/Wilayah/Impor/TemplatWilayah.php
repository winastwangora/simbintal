<?php

namespace App\Modules\Wilayah\Impor;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Templat XLSX baku untuk impor wilayah (MD-05), dapat diunduh dari panel. */
class TemplatWilayah
{
    public function buat(): string
    {
        $buku = new Spreadsheet;
        $buku->getProperties()->setTitle('Templat impor wilayah SIMBINTAL')->setCreator('SIMBINTAL');

        $lembar = $buku->getActiveSheet()->setTitle('Wilayah');
        $kepala = [...BacaBerkasWilayah::KOLOM_WAJIB, ...BacaBerkasWilayah::KOLOM_OPSIONAL];
        $lembar->fromArray($kepala, null, 'A1');
        $lembar->getStyle('A1:G1')->getFont()->setBold(true);
        $lembar->getStyle('A1:G1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D6F5DC');

        // Contoh (kode disimpan sebagai teks agar Excel tidak mengubahnya menjadi angka ilmiah).
        foreach ([['360301', 'Balaraja', '3603011001', 'Balaraja', 'kelurahan', '', ''], ['360301', 'Balaraja', '3603012003', 'Cangkudu', 'desa', '', '']] as $i => $baris) {
            foreach ($baris as $j => $nilai) {
                $lembar->setCellValueExplicit([$j + 1, $i + 2], $nilai, DataType::TYPE_STRING);
            }
        }

        $lembar->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
        $lembar->getStyle('C:C')->getNumberFormat()->setFormatCode('@');
        foreach (range('A', 'G') as $kol) {
            $lembar->getColumnDimension($kol)->setAutoSize(true);
        }
        $lembar->freezePane('A2');

        $petunjuk = $buku->createSheet()->setTitle('Petunjuk');
        $petunjuk->fromArray([
            ['Kolom', 'Wajib', 'Keterangan'],
            ['kode_kecamatan', 'ya', 'Kode Kemendagri 6 digit, tanpa titik. Contoh 360301.'],
            ['nama_kecamatan', 'ya', 'Nama kecamatan.'],
            ['kode_desa', 'ya', 'Kode Kemendagri 10 digit, diawali kode kecamatan. Contoh 3603011001.'],
            ['nama_desa', 'ya', 'Nama desa atau kelurahan.'],
            ['jenis', 'tidak', 'desa atau kelurahan. Bila kosong ditentukan dari kode (digit ke-7: 1 kelurahan, 2 desa).'],
            ['latitude, longitude', 'tidak', 'Koordinat desimal, diisi berpasangan. Bila kosong, koordinat yang ada tidak diubah.'],
            [],
            ['Impor memperbarui data berdasarkan kode. Wilayah yang tidak ada di berkas tidak dihapus atau dinonaktifkan.'],
            ['Hanya lembar pertama yang dibaca. Maksimal '.BacaBerkasWilayah::MAKS_BARIS.' baris.'],
        ], null, 'A1');
        $petunjuk->getStyle('A1:C1')->getFont()->setBold(true);
        foreach (['A', 'B', 'C'] as $kol) {
            $petunjuk->getColumnDimension($kol)->setAutoSize(true);
        }
        $buku->setActiveSheetIndex(0);

        ob_start();
        (new Xlsx($buku))->save('php://output');

        return (string) ob_get_clean();
    }
}
