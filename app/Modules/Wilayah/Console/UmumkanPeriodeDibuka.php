<?php

namespace App\Modules\Wilayah\Console;

use App\Modules\Notifikasi\Support\Pemberitahuan;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Illuminate\Console\Command;

/** BPMN 01.6: petugas yang bertugas pada suatu tahap diberi tahu sekali saat tahap itu dibuka. */
class UmumkanPeriodeDibuka extends Command
{
    protected $signature = 'jadwal:umumkan-periode';

    protected $description = 'Beri tahu petugas tahap yang baru dibuka';

    public function handle(): int
    {
        $tahun = TahunAnggaran::aktif();

        if ($tahun === null) {
            return self::SUCCESS;
        }

        $n = 0;
        $jadwal = Jadwal::where('tahun_anggaran_id', $tahun->id)->whereNull('diumumkan_pada')
            ->where('mulai', '<=', now())->where('selesai', '>', now())->orderBy('mulai')->get();

        foreach ($jadwal as $j) {
            Pemberitahuan::kirim(
                Pemberitahuan::petugas(self::peran($j->tahap)),
                'Periode dibuka',
                "{$j->tahap->namaSingkat()} {$j->program->label()} TA {$tahun->tahun} dibuka sampai {$j->selesai->translatedFormat('j F Y H:i')}.",
                '/app',
            );
            $j->forceFill(['diumumkan_pada' => now()])->save();
            $n++;
        }

        $this->info("{$n} periode diumumkan.");

        return self::SUCCESS;
    }

    /** @return list<string> */
    public static function peran(TahapJadwal $tahap): array
    {
        return match ($tahap) {
            TahapJadwal::Pendaftaran, TahapJadwal::VerifikasiDesa => ['operator_desa'],
            TahapJadwal::VerifikasiKecamatan => ['kasi_kecamatan', 'camat', 'mui_kecamatan'],
            TahapJadwal::ValidasiKabupaten => ['admin_kesra', 'mui_kabupaten'],
            TahapJadwal::Klarifikasi => ['admin_kesra', 'kasi_kecamatan', 'camat', 'mui_kecamatan'],
        };
    }
}
