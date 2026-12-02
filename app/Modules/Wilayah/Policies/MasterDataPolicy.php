<?php

namespace App\Modules\Wilayah\Policies;

use App\Models\User;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Illuminate\Database\Eloquent\Model;

/** Master data: lihat-master untuk membaca, kelola-master untuk mengubah. Dipakai semua model master. */
class MasterDataPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('lihat-master') || $user->can('kelola-master');
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('kelola-master');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can('kelola-master');
    }

    /** MD-01: wilayah yang dipakai tidak boleh dihapus; tahun anggaran aktif juga tidak. */
    public function delete(User $user, Model $model): bool
    {
        if (! $user->can('kelola-master')) {
            return false;
        }

        return match (true) {
            $model instanceof Kecamatan, $model instanceof DesaKelurahan => ! $model->dipakai(),
            $model instanceof TahunAnggaran => ! $model->aktif,
            default => true,
        };
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('kelola-master');
    }
}
