<?php

namespace App\Modules\Akun\Policies;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('kelola-akun');
    }

    public function view(User $user, User $target): bool
    {
        return $user->can('kelola-akun');
    }

    public function create(User $user): bool
    {
        return $user->can('kelola-akun');
    }

    public function update(User $user, User $target): bool
    {
        return $user->can('kelola-akun');
    }

    public function nonaktifkan(User $user, User $target): bool
    {
        return $user->can('kelola-akun') && ! $user->is($target);
    }

    public function ubahPeran(User $user, User $target): bool
    {
        return $user->can('kelola-akun') && ! $user->is($target) && ! $target->hasRole('pemohon');
    }

    /** AUTH-10: tidak boleh mengubah hak akses diri sendiri; tombol tidak tampil dan pemanggilan langsung ditolak. */
    public function updatePermissions(User $user, User $target): bool
    {
        return $user->can('kelola-akun') && ! $user->is($target);
    }

    public function hapusMenungguOtp(User $user, User $target): bool
    {
        return $user->can('kelola-akun') && $target->status === StatusAkun::MenungguOtp && $target->hasRole('pemohon');
    }

    public function delete(User $user, User $target): bool
    {
        return false; // akun tidak dihapus, hanya dinonaktifkan (AUTH-08)
    }
}
