<?php

namespace App\Modules\Usulan\Impor;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Templat XLSX baku impor penerima tahun lalu (BPMN 01.3). */
class TemplatPenerima
{
    public function buat(): string
    {
        $buku = new Spreadsheet;
        $lembar = $buku->getActiveSheet()->setTitle('Penerima');
        $lembar->fromArray([...ProsesImporPenerima::KOLOM_WAJIB, ...ProsesImporPenerima::KOLOM_OPSIONAL], null, 'A1');
        $lembar->getStyle('A1:F1')->getFont()->setBold(true);

        foreach (['2026', 'guru_ngaji', '3603011501900001', 'Contoh Nama', '3603012003', '3600000'] as $j => $nilai) {
            $lembar->setCellValueExplicit([$j + 1, 2], $nilai, DataType::TYPE_STRING);
        }

        foreach (['C', 'E'] as $kol) {
            $lembar->getStyle("{$kol}:{$kol}")->getNumberFormat()->setFormatCode('@');
        }

        $petunjuk = $buku->createSheet()->setTitle('Petunjuk');
        $petunjuk->fromArray([
            ['Kolom', 'Wajib', 'Keterangan'],
            ['tahun', 'Ya', 'Tahun anggaran penerimaan, mis. 2026'],
            ['program', 'Ya', 'guru_ngaji atau pemulasaran_jenazah'],
            ['nik', 'Ya', '16 digit, awalan 3603; disimpan sebagai indeks tersandi, bukan NIK terbuka'],
            ['nama', 'Ya', 'Nama penerima'],
            ['kode_desa', 'Ya', 'Kode Kemendagri desa/kelurahan (10 digit)'],
            ['nominal', 'Tidak', 'Rupiah tanpa titik'],
        ], null, 'A1');

        $path = sys_get_temp_dir().'/templat_penerima_'.bin2hex(random_bytes(6)).'.xlsx';

        try {
            (new Xlsx($buku))->save($path);

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }
}
