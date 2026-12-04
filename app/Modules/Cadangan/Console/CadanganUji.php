<?php

namespace App\Modules\Cadangan\Console;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Cadangan\Support\PengelolaCadangan;
use DomainException;
use Illuminate\Console\Command;

/** E13: uji pemulihan terjadwal. */
class CadanganUji extends Command
{
    protected $signature = 'cadangan:uji {nama? : Nama cadangan; bawaan yang terbaru}';

    protected $description = 'Uji pemulihan: dekripsi, cek checksum, dan verifikasi isi arsip.';

    public function handle(PengelolaCadangan $p): int
    {
        try {
            $m = $p->uji($this->argument('nama'));
        } catch (DomainException $e) {
            app(CatatAudit::class)->jalankan('cadangan.uji_gagal', null, null, ['pesan' => mb_substr($e->getMessage(), 0, 200)]);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        app(CatatAudit::class)->jalankan('cadangan.uji', null, null, ['nama' => $m['nama']]);
        $this->info("Cadangan {$m['nama']} lolos uji pemulihan.");

        return self::SUCCESS;
    }
}
