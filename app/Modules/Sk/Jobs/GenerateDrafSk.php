<?php

namespace App\Modules\Sk\Jobs;

use App\Modules\Sk\Models\DrafSk;
use App\Modules\Sk\Support\GeneratorSk;
use DomainException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** US-11.1: membuat lampiran SK (DOCX, XLSX, PDF) di antrean berat. */
class GenerateDrafSk implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $drafId)
    {
        $this->onQueue('berat');
    }

    public function handle(GeneratorSk $generator): void
    {
        $draf = DrafSk::with('daftar')->find($this->drafId);

        if ($draf === null) {
            return;
        }

        try {
            $generator->buat($draf);
        } catch (DomainException $e) {
            $draf->forceFill(['status' => 'gagal', 'pesan_galat' => mb_substr($e->getMessage(), 0, 300)])->save();
        } catch (Throwable $e) {
            report($e);
            $draf->forceFill(['status' => 'gagal', 'pesan_galat' => 'Pembuatan draf gagal. Hubungi administrator.'])->save();
        }
    }
}
