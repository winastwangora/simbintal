<?php

namespace App\Modules\Wilayah\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Parameter aturan validasi: kelola-parameter untuk mengubah, lihat-master untuk membaca. */
class ParameterAturanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('lihat-master') || $user->can('kelola-parameter');
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('kelola-parameter');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can('kelola-parameter');
    }

    public function delete(User $user, Model $model): bool
    {
        return false; // aturan dinonaktifkan lewat tindakan, tidak dihapus
    }
}
