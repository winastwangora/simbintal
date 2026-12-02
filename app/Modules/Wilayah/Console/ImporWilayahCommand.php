<?php

namespace App\Modules\Wilayah\Console;

use App\Modules\Wilayah\Impor\ProsesImporWilayah;
use App\Modules\Wilayah\Models\ImporWilayah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImporWilayahCommand extends Command
{
    protected $signature = 'wilayah:impor {berkas : Jalur berkas XLSX/CSV sesuai templat}';

    protected $description = 'Impor kecamatan dan desa/kelurahan dari berkas templat (langsung, tanpa antrean)';

    public function handle(ProsesImporWilayah $proses): int
    {
        $sumber = (string) $this->argument('berkas');

        if (! is_file($sumber)) {
            $this->error("Berkas tidak ditemukan: {$sumber}");

            return self::FAILURE;
        }

        $path = 'impor-wilayah/'.Str::ulid().'.'.pathinfo($sumber, PATHINFO_EXTENSION);
        Storage::disk('local')->put($path, (string) file_get_contents($sumber));

        $impor = $proses->jalankan(ImporWilayah::create(['nama_berkas' => basename($sumber), 'path' => $path, 'status' => 'menunggu']));

        if ($impor->status === 'gagal') {
            $this->error((string) $impor->pesan_galat);

            return self::FAILURE;
        }

        $this->info("Selesai: {$impor->berhasil}/{$impor->total} baris; {$impor->kecamatan_baru} kecamatan baru, {$impor->desa_baru} desa/kelurahan baru, {$impor->diperbarui} diperbarui.");

        foreach (array_slice($impor->anomali ?? [], 0, 20) as $a) {
            $this->warn("  baris {$a['baris']} ({$a['kode']}): {$a['pesan']}");
        }

        if ($impor->jumlahAnomali() > 20) {
            $this->warn('  ... dan '.($impor->jumlahAnomali() - 20).' anomali lain (lihat panel Impor wilayah).');
        }

        return $impor->jumlahAnomali() > 0 ? self::FAILURE : self::SUCCESS;
    }
}
