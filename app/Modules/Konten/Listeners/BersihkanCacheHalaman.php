<?php

namespace App\Modules\Konten\Listeners;

use App\Modules\Konten\Events\MenuDiubah;
use App\Modules\Konten\Support\CacheHalaman;
use App\Modules\Konten\Support\MenuPublik;

/**
 * Sinkron (bukan antrean) agar halaman publik tidak pernah usang setelah admin menyimpan.
 */
class BersihkanCacheHalaman
{
    public function handle(object $event): void
    {
        if ($event instanceof MenuDiubah) {
            MenuPublik::lupakan();
        }

        CacheHalaman::segarkan();
    }
}
