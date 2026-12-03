<?php

namespace App\Modules\Notifikasi\Listeners;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Notifikasi\Notifications\TindakanMenunggu;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Events\StatusUsulanBerubah;
use App\Modules\Usulan\Models\Usulan;
use Illuminate\Support\Collection;

/** US-12.1: petugas jenjang berikutnya diberi tahu ketika usulan sampai ke mejanya. */
class PemberitahuanPetugas
{
    public function handle(StatusUsulanBerubah $e): void
    {
        $usulan = Usulan::withoutGlobalScopes()->with('desaKelurahan')->find($e->usulanId);

        if ($usulan === null) {
            return;
        }

        [$penerima, $tautan] = match ($e->ke) {
            StatusUsulan::DiajukanDesa => [$this->petugas(['kasi_kecamatan'], $usulan->desaKelurahan->kecamatan_id), '/app/verifikasi-kecamatan'],
            StatusUsulan::DiverifikasiKecamatan => [$this->petugas(['camat', 'mui_kecamatan'], $usulan->desaKelurahan->kecamatan_id), '/app/verifikasi-kecamatan'],
            StatusUsulan::DirekomendasikanKecamatan, StatusUsulan::DisetujuiMuiKabupaten => [$this->petugas(['admin_kesra'], null), '/app/verifikasi-kabupaten'],
            StatusUsulan::DivalidasiKesra => [$this->petugas(['mui_kabupaten'], null), '/app/verifikasi-kabupaten'],
            default => [collect(), ''],
        };

        $judul = 'Usulan menunggu tindakan';
        $isi = 'Status: '.$e->ke->label().'.';

        foreach ($penerima as $p) {
            $p->notify(new TindakanMenunggu($judul, $isi, $tautan));
        }
    }

    /**
     * @param  list<string>  $peran
     * @return Collection<int, User>
     */
    private function petugas(array $peran, ?int $kecamatanId): Collection
    {
        return User::role($peran)->where('status', StatusAkun::Aktif->value)
            ->when($kecamatanId !== null, fn ($q) => $q->where('wilayah_type', PeranPetugas::KECAMATAN)->where('wilayah_id', $kecamatanId))
            ->get();
    }
}
