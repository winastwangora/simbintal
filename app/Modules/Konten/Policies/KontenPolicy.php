<?php

namespace App\Modules\Konten\Policies;

use App\Models\User;
use App\Modules\Konten\Enums\StatusKonten;
use App\Modules\Konten\Models\Konten;

class KontenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('edit-konten') || $user->can('terbitkan-konten');
    }

    public function view(User $user, Konten $konten): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('edit-konten');
    }

    public function update(User $user, Konten $konten): bool
    {
        return $user->can('edit-konten');
    }

    public function ajukanTinjauan(User $user, Konten $konten): bool
    {
        return $user->can('edit-konten');
    }

    /**
     * US-4.6: pada alur satu tingkat pemegang edit-konten dan terbitkan-konten boleh langsung
     * menerbitkan; pada dua tingkat konten harus melalui tinjauan oleh orang lain.
     */
    public function terbitkan(User $user, Konten $konten): bool
    {
        if (! $user->can('terbitkan-konten')) {
            return false;
        }

        if (config('simbintal.cms.alur_terbit') === 'satu_tingkat') {
            return true;
        }

        // Konten yang pernah terbit (turun/terjadwal) tidak perlu ditinjau ulang.
        if ($konten->status !== StatusKonten::MenungguTinjauan) {
            return $konten->status !== StatusKonten::Draf;
        }

        return $konten->penulis_id !== $user->getKey();
    }

    public function turunkan(User $user, Konten $konten): bool
    {
        return $user->can('terbitkan-konten');
    }

    public function delete(User $user, Konten $konten): bool
    {
        return $user->can('terbitkan-konten');
    }

    public function restore(User $user, Konten $konten): bool
    {
        return $user->can('terbitkan-konten');
    }

    public function forceDelete(User $user, Konten $konten): bool
    {
        return false; // CMS-07: konten dapat dipulihkan, tidak dihapus permanen.
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('terbitkan-konten');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('terbitkan-konten');
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
