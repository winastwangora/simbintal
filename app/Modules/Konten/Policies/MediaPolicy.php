<?php

namespace App\Modules\Konten\Policies;

use App\Models\User;
use App\Modules\Konten\Models\Media;

/** CMS-03: pustaka media dikelola Editor Konten. */
class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('edit-konten');
    }

    public function view(User $user, Media $media): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('edit-konten');
    }

    public function update(User $user, Media $media): bool
    {
        return $user->can('edit-konten');
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->can('terbitkan-konten');
    }
}
