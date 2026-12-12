<?php

namespace App\Modules\Validasi\Jobs;

use App\Modules\Nominatif\Models\DaftarNominatif;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\TahapValidasi;
use App\Modules\Validasi\Support\MesinValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/** US-7.2, VKB-02: validasi seluruh usulan terkirim per program per tahun anggaran, chunk 500, progres di cache. */
class ValidasiMassal implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public int $tahunAnggaranId, public string $program)
    {
        $this->onQueue('berat');
    }

    public static function kunci(int $tahunId, string $program): string
    {
        return "validasi_massal:{$tahunId}:{$program}";
    }

    /** @return array{total: int, selesai: int, status: string}|null */
    public static function progres(int $tahunId, string $program): ?array
    {
        return Cache::get(self::kunci($tahunId, $program));
    }

    public function handle(MesinValidasi $mesin): void
    {
        $kunci = self::kunci($this->tahunAnggaranId, $this->program);
        $q = fn () => Usulan::withoutGlobalScopes()
            ->where('tahun_anggaran_id', $this->tahunAnggaranId)
            ->where('program', ProgramInsentif::from($this->program)->value)
            ->where('status', '!=', StatusUsulan::Draf->value);

        $total = $q()->count();
        $selesai = 0;
        Cache::put($kunci, ['total' => $total, 'selesai' => 0, 'status' => 'berjalan'], 3600);

        $q()->with(['pemohon', 'pernyataan', 'berkas'])->orderBy('id')->chunkById(500, function ($usulan) use ($mesin, $kunci, $total, &$selesai) {
            foreach ($usulan as $u) {
                $mesin->jalankan($u, TahapValidasi::Massal);
                $selesai++;
            }

            Cache::put($kunci, ['total' => $total, 'selesai' => $selesai, 'status' => 'berjalan'], 3600);
        });

        // VKB-04: kunci nominatif membutuhkan validasi massal yang lebih baru daripada perubahan usulan terakhir.
        DaftarNominatif::updateOrCreate(['tahun_anggaran_id' => $this->tahunAnggaranId, 'program' => $this->program], ['validasi_massal_pada' => now()]);
        Cache::put($kunci, ['total' => $total, 'selesai' => $selesai, 'status' => 'selesai'], 3600);
    }

    public function failed(): void
    {
        Cache::put(self::kunci($this->tahunAnggaranId, $this->program), ['total' => 0, 'selesai' => 0, 'status' => 'gagal'], 3600);
    }
}
