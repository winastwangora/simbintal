<?php

namespace App\Modules\Wilayah\Support;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Cakupan wilayah (AUTH-05): membatasi kueri sesuai wilayah pengguna login. Gagal tertutup: tamu, pengguna tanpa
 * peran/wilayah yang jelas, dan proses tanpa pengguna tidak melihat apa pun. Peran kabupaten melihat semua.
 * Job sistem melepas scope secara eksplisit dengan withoutGlobalScope.
 */
/** @implements Scope<Model> */
class WilayahScope implements Scope
{
    public function __construct(
        private readonly ?string $kolomKecamatan = null,
        private readonly ?string $kolomDesa = null,
        private readonly ?string $kolomPemohon = null,
    ) {}

    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        // Tanpa pengguna login: tertutup, juga di konsol/antrean. Job sistem melepas scope secara eksplisit
        // dengan withoutGlobalScope(WilayahScope::class) (PRD 4), bukan karena kebetulan tidak ada pengguna.
        if (! $user instanceof User) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $tabel = $model->getTable();

        if ($user->hasAnyRole(['admin_kesra', 'mui_kabupaten', 'pimpinan'])) {
            return;
        }

        if ($user->hasRole('operator_desa') && $user->wilayah_type === PeranPetugas::DESA && $user->wilayah_id !== null && $this->kolomDesa !== null) {
            $builder->where("{$tabel}.{$this->kolomDesa}", $user->wilayah_id);

            return;
        }

        if ($user->hasAnyRole(['kasi_kecamatan', 'camat', 'mui_kecamatan']) && $user->wilayah_type === PeranPetugas::KECAMATAN && $user->wilayah_id !== null && $this->kolomKecamatan !== null) {
            $builder->where("{$tabel}.{$this->kolomKecamatan}", $user->wilayah_id);

            return;
        }

        if ($user->hasRole('pemohon') && $this->kolomPemohon !== null) {
            $builder->where("{$tabel}.{$this->kolomPemohon}", $user->getKey());

            return;
        }

        $builder->whereRaw('1 = 0');
    }
}
