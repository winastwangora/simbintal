<?php

namespace App\Modules\Cadangan\Console;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Cadangan\Support\PengelolaCadangan;
use DomainException;
use Illuminate\Console\Command;

/** E13: ekstrak cadangan untuk pemulihan manual. */
class CadanganPulihkan extends Command
{
    protected $signature = 'cadangan:pulihkan {nama} {tujuan : Direktori kosong tujuan ekstrak}';

    protected $description = 'Ekstrak cadangan ke direktori untuk pemulihan manual (dump basis data + berkas/).';

    public function handle(PengelolaCadangan $p): int
    {
        try {
            $p->ekstrak((string) $this->argument('nama'), (string) $this->argument('tujuan'));
        } catch (DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        app(CatatAudit::class)->jalankan('cadangan.pulihkan', null, null, ['nama' => $this->argument('nama')]);
        $this->info('Diekstrak. Impor db.sql ke MySQL dan salin berkas/ ke storage/app/private.');

        return self::SUCCESS;
    }
}
