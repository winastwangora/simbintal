<?php

namespace App\Modules\Akun\Console;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use Illuminate\Console\Command;

/**
 * BP-08C (08.18), LaporanTinjauanAkses: ringkasan akun petugas yang tidak dipakai, undangan aktivasi yang kedaluwarsa,
 * dan pemegang hak akses tambahan, dikirim ke pengelola akun untuk ditinjau. Ringkasannya dicatat di audit.
 */
class TinjauanAksesCommand extends Command
{
    protected $signature = 'akun:tinjauan-akses';

    protected $description = 'Susun laporan tinjauan akses petugas dan beri tahu pengelola akun';

    public function handle(): int
    {
        $petugas = User::role(PeranPetugas::semua());
        $batas = now()->subDays((int) config('simbintal.akun.tidak_dipakai_hari'));

        $ringkasan = [
            'tidak_dipakai' => (clone $petugas)->where('status', StatusAkun::Aktif->value)
                ->where(fn ($q) => $q->where('last_login_at', '<', $batas)->orWhere(fn ($w) => $w->whereNull('last_login_at')->where('created_at', '<', $batas)))
                ->count(),
            'aktivasi_kedaluwarsa' => (clone $petugas)->where('status', StatusAkun::MenungguAktivasi->value)
                ->where('created_at', '<', now()->subHours((int) config('simbintal.akun.aktivasi_jam')))->count(),
            'hak_tambahan' => User::permission(PeranPetugas::HAK_TAMBAHAN)->where('status', StatusAkun::Aktif->value)->count(),
            'petugas_aktif' => (clone $petugas)->where('status', StatusAkun::Aktif->value)->count(),
        ];

        app(CatatAudit::class)->jalankan('akun.tinjauan_akses', null, null, $ringkasan);
        Pemberitahuan::kirim(
            Pemberitahuan::berizin('kelola-akun'),
            'Tinjauan akses berkala',
            "{$ringkasan['petugas_aktif']} akun petugas aktif. Tidak dipakai lebih dari ".config('simbintal.akun.tidak_dipakai_hari')." hari: {$ringkasan['tidak_dipakai']}. "
                ."Undangan aktivasi kedaluwarsa: {$ringkasan['aktivasi_kedaluwarsa']}. Pemegang hak akses tambahan: {$ringkasan['hak_tambahan']}. "
                .'Tinjau bersama unit pengusul, lalu nonaktifkan atau ubah akses yang tidak diperlukan.',
            '/admin/akun-petugas',
        );

        $this->info(json_encode($ringkasan, JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
