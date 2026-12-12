<?php

namespace App\Modules\Usulan\Jobs;

use App\Modules\Usulan\Impor\ProsesImporPenerima;
use App\Modules\Usulan\Models\ImporPenerima;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Impor penerima tahun lalu di antrean 'berat'; upsert per baris sehingga aman dicoba ulang. */
class ImporPenerimaJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public ImporPenerima $impor)
    {
        $this->onQueue('berat');
    }

    public function handle(ProsesImporPenerima $proses): void
    {
        $proses->jalankan($this->impor);
    }

    public function failed(Throwable $e): void
    {
        $this->impor->update(['status' => 'gagal', 'pesan_galat' => 'Proses impor terhenti. Coba lagi atau hubungi admin.', 'selesai_pada' => now()]);
    }
}
