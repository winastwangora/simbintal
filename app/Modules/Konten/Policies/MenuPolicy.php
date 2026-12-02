<?php

namespace App\Modules\Konten\Policies;

use App\Models\User;
use App\Modules\Konten\Models\Menu;

/** US-4.7: Editor Konten mengatur menu navigasi. */
class MenuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('edit-konten');
    }

    public function view(User $user, Menu $menu): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('edit-konten');
    }

    public function update(User $user, Menu $menu): bool
    {
        return $user->can('edit-konten');
    }

    public function delete(User $user, Menu $menu): bool
    {
        return $user->can('edit-konten');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('edit-konten');
    }
}
