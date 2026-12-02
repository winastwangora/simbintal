<?php

namespace App\Modules\Wilayah\Jobs;

use App\Modules\Wilayah\Impor\ProsesImporWilayah;
use App\Modules\Wilayah\Models\ImporWilayah;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/** Impor berjalan di antrean 'berat' (PRD 11), timeout 600 detik. */
class ImporWilayahJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct(public ImporWilayah $impor)
    {
        $this->onQueue('berat');
    }

    public function handle(ProsesImporWilayah $proses): void
    {
        $proses->jalankan($this->impor);
    }

    public function failed(Throwable $e): void
    {
        $this->impor->update(['status' => 'gagal', 'pesan_galat' => 'Proses impor terhenti. Coba lagi atau hubungi admin.', 'selesai_pada' => now()]);
    }
}
