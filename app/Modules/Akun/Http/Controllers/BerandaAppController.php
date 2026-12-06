<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BerandaAppController
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $tahun = TahunAnggaran::aktif();

        $menunggu = $user->can('verifikasi-akun-pemohon')
            ? Pemohon::whereHas('pengguna', fn ($q) => $q->where('status', StatusAkun::MenungguVerifikasi->value))->count()
            : 0;

        // Ringkasan per nada status. Usulan terskop wilayah (fail-closed), jadi angka hanya mencakup wilayah petugas.
        $ringkasan = null;
        if ($tahun && ! $user->hasRole('pemohon') && ($user->can('lihat-laporan') || $user->can('verifikasi-desa'))) {
            $ringkasan = ['total' => 0, 'proses' => 0, 'sukses' => 0, 'peringatan' => 0, 'bahaya' => 0, 'netral' => 0];
            $per = Usulan::query()->where('tahun_anggaran_id', $tahun->id)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
            foreach ($per as $kode => $n) {
                $ringkasan[StatusUsulan::from((string) $kode)->nada()] += (int) $n;
                $ringkasan['total'] += (int) $n;
            }
        }

        $usulan = $user->hasRole('pemohon') && $tahun
            ? Usulan::query()->where('user_id', $user->id)->where('tahun_anggaran_id', $tahun->id)->first()
            : null;

        return view('app.beranda', [
            'user' => $user,
            'peran' => (string) $user->getRoleNames()->first(),
            'menunggu' => $menunggu,
            'tahun' => $tahun,
            'ringkasan' => $ringkasan,
            'usulan' => $usulan,
            'terbaru' => $user->notifications()->latest()->limit(4)->get(),
        ]);
    }
}
