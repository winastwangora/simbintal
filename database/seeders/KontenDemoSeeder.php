<?php

namespace Database\Seeders;

use App\Modules\Konten\Actions\SimpanKonten;
use App\Modules\Konten\Actions\UbahStatusKonten;
use Illuminate\Database\Seeder;

/** Konten sintetis untuk staging, demo, dan uji kualitas web (SEC-10). */
class KontenDemoSeeder extends Seeder
{
    public function run(): void
    {
        $simpan = app(SimpanKonten::class);
        $status = app(UbahStatusKonten::class);

        foreach ([
            ['berita', 'Pendaftaran Guru Ngaji Dibuka', 'Pengumuman jadwal pendaftaran insentif.'],
            ['berita', 'Sosialisasi SIMBINTAL ke 29 Kecamatan', 'Kegiatan sosialisasi tahap awal.'],
            ['agenda', 'Rapat Koordinasi Verifikasi Desa', 'Koordinasi jadwal verifikasi desa dan kelurahan.'],
        ] as [$tipe, $judul, $ringkasan]) {
            $status->terbitkan($simpan->jalankan([
                'tipe' => $tipe,
                'judul' => $judul,
                'ringkasan' => $ringkasan,
                'isi' => "<p>{$ringkasan} Konten ini sintetis.</p>",
            ]));
        }
    }
}
