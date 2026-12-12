<?php

namespace App\Modules\Sk\Jobs;

use App\Models\User;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use App\Modules\Sk\Models\DrafSk;
use App\Modules\Sk\Support\GagalSementara;
use App\Modules\Sk\Support\GeneratorSk;
use DomainException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * US-11.1: membuat lampiran SK (DOCX, XLSX, PDF) di antrean berat. Kegagalan sementara (layanan PDF, galat tak
 * terduga) dicoba ulang sampai 3 kali (PRD 11); galat isian langsung menandai draf gagal. Pembuat draf diberi tahu.
 */
class GenerateDrafSk implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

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
        } catch (Throwable $e) {
            $sementara = $e instanceof GagalSementara || ! $e instanceof DomainException;

            if ($sementara && $this->job !== null && $this->attempts() < $this->tries) {
                $this->release($this->backoff[$this->attempts() - 1] ?? 300);

                return;
            }

            if (! $e instanceof DomainException) {
                report($e);
            }

            $draf->forceFill(['status' => 'gagal', 'pesan_galat' => $e instanceof DomainException ? mb_substr($e->getMessage(), 0, 300) : 'Pembuatan draf gagal. Hubungi administrator.'])->save();
        }

        $this->beriTahuPembuat($draf->fresh() ?? $draf);
    }

    private function beriTahuPembuat(DrafSk $draf): void
    {
        $pembuat = User::find($draf->dibuat_oleh);

        if ($pembuat === null) {
            return;
        }

        $siap = $draf->status === 'selesai';
        Pemberitahuan::kirim(
            [$pembuat],
            $siap ? 'Draf SK siap' : 'Draf SK gagal dibuat',
            $siap ? "Draf SK nomor {$draf->nomor_sk} versi {$draf->versi} siap diunduh." : "Draf SK nomor {$draf->nomor_sk} versi {$draf->versi} gagal dibuat: {$draf->pesan_galat}",
            '/app/sk/'.$draf->daftar->program->value,
        );
    }
}
