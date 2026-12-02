<?php

namespace App\Modules\Akun\Console;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Notifications\PengingatVerifikasiAkun;
use App\Modules\Akun\Support\PeranPetugas;
use Illuminate\Console\Command;

/** O-13: harian 08.00 WIB; ambang 3 hari kerja (Senin sampai Jumat; hari libur nasional tidak dihitung). */
class PengingatVerifikasiAkunCommand extends Command
{
    protected $signature = 'pengingat:verifikasi-akun';

    protected $description = 'Ingatkan operator desa atas akun pemohon yang menunggu verifikasi > 3 hari kerja';

    public function handle(): int
    {
        $batas = now()->subWeekdays(3);

        $menunggu = Pemohon::withoutGlobalScopes()
            ->whereHas('pengguna', fn ($q) => $q->where('status', StatusAkun::MenungguVerifikasi->value)->where('updated_at', '<=', $batas))
            ->get(['desa_kelurahan_id'])
            ->countBy('desa_kelurahan_id');

        $dikirim = 0;

        foreach ($menunggu as $desaId => $jumlah) {
            User::role('operator_desa')
                ->where('status', StatusAkun::Aktif->value)
                ->where('wilayah_type', PeranPetugas::DESA)
                ->where('wilayah_id', $desaId)
                ->each(function (User $operator) use ($jumlah, &$dikirim) {
                    $operator->notify(new PengingatVerifikasiAkun($jumlah));
                    $dikirim++;
                });
        }

        $this->info("{$dikirim} pengingat dikirim.");

        return self::SUCCESS;
    }
}
