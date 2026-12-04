<?php

namespace App\Modules\Cadangan\Console;

use App\Modules\Cadangan\Support\PengelolaCadangan;
use Illuminate\Console\Command;

/** E13: retensi cadangan (bawaan 30 hari). */
class CadanganBersihkan extends Command
{
    protected $signature = 'cadangan:bersihkan {--hari= : Retensi hari (bawaan 30)}';

    protected $description = 'Hapus cadangan yang melewati masa retensi; cadangan terbaru selalu dipertahankan.';

    public function handle(PengelolaCadangan $p): int
    {
        $n = $p->bersihkan($this->option('hari') === null ? null : (int) $this->option('hari'));
        $this->info("{$n} cadangan dihapus.");

        return self::SUCCESS;
    }
}
