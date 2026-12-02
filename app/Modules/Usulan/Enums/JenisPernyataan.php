<?php

namespace App\Modules\Usulan\Enums;

/** REG-09, REG-10: pernyataan berversi; perubahan teks menaikkan VERSI sehingga persetujuan lama tetap terbaca. */
enum JenisPernyataan: string
{
    case KebenaranData = 'kebenaran_data';
    case Privasi = 'privasi';

    public const VERSI = 'v1';

    public function judul(): string
    {
        return match ($this) {
            self::KebenaranData => 'Pernyataan kebenaran data',
            self::Privasi => 'Pemberitahuan privasi',
        };
    }

    public function teks(): string
    {
        return match ($this) {
            self::KebenaranData => 'Saya menyatakan bahwa seluruh data dan berkas yang saya kirim adalah benar dan dapat dipertanggungjawabkan. Saya bersedia usulan saya dibatalkan apabila terbukti memberikan keterangan palsu.',
            self::Privasi => 'Saya memahami bahwa NIK, KTP-el, nomor rekening, dan NPWP saya dipakai hanya untuk verifikasi dan penyaluran insentif oleh Bagian Kesejahteraan Rakyat Kabupaten Tangerang, disimpan dengan pengamanan, dan hanya dilihat petugas yang berwenang.',
        };
    }
}
