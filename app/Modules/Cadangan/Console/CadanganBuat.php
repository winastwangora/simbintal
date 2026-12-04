<?php

namespace App\Modules\Cadangan\Console;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Cadangan\Support\PengelolaCadangan;
use DomainException;
use Illuminate\Console\Command;

/** E13: cadangan harian terenkripsi (basis data + berkas private). */
class CadanganBuat extends Command
{
    protected $signature = 'cadangan:buat';

    protected $description = 'Buat cadangan terenkripsi (basis data + berkas private).';

    public function handle(PengelolaCadangan $p): int
    {
        try {
            $m = $p->buat();
        } catch (DomainException $e) {
            app(CatatAudit::class)->jalankan('cadangan.gagal', null, null, ['pesan' => mb_substr($e->getMessage(), 0, 200)]);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        app(CatatAudit::class)->jalankan('cadangan.buat', null, null, ['nama' => $m['nama'], 'ukuran' => $m['ukuran'], 'berkas' => $m['berkas']]);
        $this->info("Cadangan {$m['nama']} dibuat ({$m['ukuran']} byte, {$m['berkas']} berkas).");

        return self::SUCCESS;
    }
}
