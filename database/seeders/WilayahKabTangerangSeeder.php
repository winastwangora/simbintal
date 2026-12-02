<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/** Memuat 29 kecamatan dan 274 desa/kelurahan Kabupaten Tangerang (lihat database/data/SUMBER.md). */
class WilayahKabTangerangSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('wilayah:impor', ['berkas' => database_path('data/wilayah-kab-tangerang-2025.csv')]);
        $this->command?->getOutput()->write(Artisan::output());
    }
}
