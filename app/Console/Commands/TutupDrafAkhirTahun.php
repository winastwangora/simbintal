<?php

namespace App\Console\Commands;

use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Illuminate\Console\Command;

/** Rancangan Basis Data 9.1 (retensi): draf yang tidak dikirim sampai akhir tahun anggaran menjadi Tidak Diajukan; data tetap disimpan. */
class TutupDrafAkhirTahun extends Command
{
    protected $signature = 'usulan:tutup-draf-akhir-tahun';

    protected $description = 'Menutup draf usulan tahun anggaran yang sudah berakhir';

    public function handle(UbahStatusUsulan $ubah): int
    {
        $tahunLewat = TahunAnggaran::where('tahun', '<', now()->year)->pluck('id');
        $total = 0;

        Usulan::withoutGlobalScopes()->whereIn('tahun_anggaran_id', $tahunLewat)->where('status', StatusUsulan::Draf->value)
            ->orderBy('id')->chunkById(200, function ($usulan) use ($ubah, &$total) {
                foreach ($usulan as $u) {
                    $ubah->jalankan($u, StatusUsulan::TidakDiajukan, null, 'Draf tidak dikirim sampai akhir tahun anggaran.', true);
                    $total++;
                }
            });

        $this->info("{$total} draf ditutup.");

        return self::SUCCESS;
    }
}
