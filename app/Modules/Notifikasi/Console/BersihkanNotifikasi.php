<?php

namespace App\Modules\Notifikasi\Console;

use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

/** Rancangan Basis Data (retensi): notifikasi disimpan 12 bulan. Dihapus bertahap agar tidak mengunci tabel lama. */
class BersihkanNotifikasi extends Command
{
    protected $signature = 'notifikasi:bersihkan';

    protected $description = 'Hapus notifikasi yang lebih tua dari masa retensi';

    public function handle(): int
    {
        $batas = now()->subMonths((int) config('simbintal.retensi.notifikasi_bulan'));
        $total = 0;

        do {
            $id = DatabaseNotification::where('created_at', '<', $batas)->limit(1000)->pluck('id');
            $total += $id->isEmpty() ? 0 : DatabaseNotification::whereIn('id', $id)->delete();
        } while ($id->count() === 1000);

        $this->info("{$total} notifikasi lama dihapus.");

        return self::SUCCESS;
    }
}
