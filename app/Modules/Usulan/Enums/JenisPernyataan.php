<?php

namespace App\Modules\Usulan\Enums;

use App\Modules\Wilayah\Enums\ProgramInsentif;

/**
 * REG-09, REG-10: pernyataan berversi; perubahan teks menaikkan VERSI sehingga persetujuan lama tetap terbaca.
 * BPMN 02.7: pernyataan bukan Ketua RT/RW (khusus Pemulasaran Jenazah, VAL-07) dan tidak menerima bantuan sejenis (VAL-08).
 */
enum JenisPernyataan: string
{
    case KebenaranData = 'kebenaran_data';
    case Privasi = 'privasi';
    case TidakMenerimaBantuan = 'tidak_menerima_bantuan';
    case BukanKetuaRtRw = 'bukan_ketua_rt_rw';

    public const VERSI = 'v1';

    /** @return list<self> pernyataan yang wajib disetujui pada program ini, dalam urutan tampil */
    public static function untuk(ProgramInsentif $program): array
    {
        return $program === ProgramInsentif::PemulasaranJenazah
            ? [self::KebenaranData, self::BukanKetuaRtRw, self::TidakMenerimaBantuan, self::Privasi]
            : [self::KebenaranData, self::TidakMenerimaBantuan, self::Privasi];
    }

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return in_array($this, self::untuk($program), true);
    }

    public function judul(): string
    {
        return match ($this) {
            self::KebenaranData => 'Pernyataan kebenaran data',
            self::Privasi => 'Pemberitahuan privasi',
            self::TidakMenerimaBantuan => 'Pernyataan tidak menerima bantuan sejenis',
            self::BukanKetuaRtRw => 'Pernyataan bukan Ketua RT/RW',
        };
    }

    public function teks(): string
    {
        return match ($this) {
            self::KebenaranData => 'Saya menyatakan bahwa seluruh data dan berkas yang saya kirim adalah benar dan dapat dipertanggungjawabkan. Saya bersedia usulan saya dibatalkan apabila terbukti memberikan keterangan palsu.',
            self::Privasi => 'Saya memahami bahwa NIK, KTP-el, nomor rekening, dan NPWP saya dipakai hanya untuk verifikasi dan penyaluran insentif oleh Bagian Kesejahteraan Rakyat Kabupaten Tangerang, disimpan dengan pengamanan, dan hanya dilihat petugas yang berwenang.',
            self::TidakMenerimaBantuan => 'Saya menyatakan bahwa pada tahun anggaran ini saya tidak menerima insentif atau bantuan sejenis untuk kegiatan yang sama dari sumber anggaran lain.',
            self::BukanKetuaRtRw => 'Saya menyatakan bahwa saya tidak sedang menjabat sebagai Ketua RT atau Ketua RW.',
        };
    }
}
