<?php

namespace App\Modules\Notifikasi\Support;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Notifikasi\Notifications\TindakanMenunggu;
use Illuminate\Support\Collection;

/** US-12.1: penerima pemberitahuan lonceng (hanya akun aktif) dan pengirimannya. */
final class Pemberitahuan
{
    /**
     * @param  list<string>  $peran
     * @return Collection<int, User>
     */
    public static function petugas(array $peran, ?string $jenisWilayah = null, ?int $wilayahId = null): Collection
    {
        return User::role($peran)->where('status', StatusAkun::Aktif->value)
            ->when($jenisWilayah !== null, fn ($q) => $q->where('wilayah_type', $jenisWilayah)->where('wilayah_id', $wilayahId))
            ->get();
    }

    /** @return Collection<int, User> */
    public static function operatorDesa(int $desaId): Collection
    {
        return self::petugas(['operator_desa'], PeranPetugas::DESA, $desaId);
    }

    /**
     * @param  list<string>  $peran
     * @return Collection<int, User>
     */
    public static function kecamatan(array $peran, int $kecamatanId): Collection
    {
        return self::petugas($peran, PeranPetugas::KECAMATAN, $kecamatanId);
    }

    /** @return Collection<int, User> */
    public static function berizin(string $izin): Collection
    {
        return User::permission($izin)->where('status', StatusAkun::Aktif->value)->get();
    }

    /** BPMN 08.4: operator desa pemohon diberi tahu saat akun pemohon siap diverifikasi. */
    public static function akunPemohonMenunggu(User $pemohon): void
    {
        $desaId = Pemohon::withoutGlobalScopes()->where('user_id', $pemohon->id)->value('desa_kelurahan_id');

        if ($desaId !== null) {
            self::kirim(self::operatorDesa((int) $desaId), 'Akun pemohon menunggu verifikasi', "Akun {$pemohon->name} menunggu verifikasi data dan KTP-el.", '/app/verifikasi-akun');
        }
    }

    /** @param  iterable<User>  $penerima */
    public static function kirim(iterable $penerima, string $judul, string $isi, string $tautan): void
    {
        foreach ($penerima as $u) {
            $u->notify(new TindakanMenunggu($judul, $isi, $tautan));
        }
    }
}
