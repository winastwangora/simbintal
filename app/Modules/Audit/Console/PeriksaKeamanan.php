<?php

namespace App\Modules\Audit\Console;

use App\Modules\Audit\Support\PemeriksaKonfigurasi;
use Illuminate\Console\Command;

/** E13: php artisan keamanan:periksa; gagal (exit 1) bila ada butir hardening yang belum terpenuhi. */
class PeriksaKeamanan extends Command
{
    protected $signature = 'keamanan:periksa';

    protected $description = 'Periksa konfigurasi hardening staging/production.';

    public function handle(PemeriksaKonfigurasi $p): int
    {
        $gagal = 0;

        foreach ($p->periksa() as $r) {
            $this->line(($r['ok'] ? '[OK]   ' : '[GAGAL] ').$r['kode'].($r['ok'] ? '' : ': '.$r['pesan']));
            $gagal += $r['ok'] ? 0 : 1;
        }

        $gagal === 0 ? $this->info('Semua butir terpenuhi.') : $this->error("{$gagal} butir belum terpenuhi.");

        return $gagal === 0 ? self::SUCCESS : self::FAILURE;
    }
}
