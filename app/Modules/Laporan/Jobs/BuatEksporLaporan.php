<?php

namespace App\Modules\Laporan\Jobs;

use App\Modules\Laporan\Models\EksporLaporan;
use App\Modules\Laporan\Support\PenulisEkspor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** US-12.4: ekspor besar (lebih dari 5.000 baris) dibuat di antrean berat. */
class BuatEksporLaporan implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public int $eksporId)
    {
        $this->onQueue('berat');
    }

    public function handle(PenulisEkspor $penulis): void
    {
        $e = EksporLaporan::find($this->eksporId);

        if ($e === null) {
            return;
        }

        try {
            $penulis->tulis($e);
        } catch (Throwable $t) {
            if ($this->job !== null && $this->attempts() < $this->tries) {
                $this->release($this->backoff[$this->attempts() - 1] ?? 300);

                return;
            }

            report($t);
            $e->forceFill(['status' => 'gagal', 'pesan_galat' => 'Ekspor gagal dibuat. Coba lagi atau hubungi administrator.'])->save();
        }
    }
}
