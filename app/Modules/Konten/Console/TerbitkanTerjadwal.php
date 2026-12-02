<?php

namespace App\Modules\Konten\Console;

use App\Modules\Konten\Actions\UbahStatusKonten;
use Illuminate\Console\Command;

class TerbitkanTerjadwal extends Command
{
    protected $signature = 'konten:terbitkan-terjadwal';

    protected $description = 'Terbitkan konten terjadwal yang waktunya telah tiba';

    public function handle(UbahStatusKonten $aksi): int
    {
        $this->info($aksi->terbitkanTerjadwal().' konten diterbitkan.');

        return self::SUCCESS;
    }
}
