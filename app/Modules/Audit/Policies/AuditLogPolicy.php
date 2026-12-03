<?php

namespace App\Modules\Audit\Policies;

use App\Models\User;
use App\Modules\Audit\Models\AuditLog;

/** US-12.2: jejak audit hanya dapat dibaca (dan hanya oleh pemegang hak lihat-audit); tidak pernah diubah. */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('lihat-audit');
    }

    public function view(User $user, AuditLog $log): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $log): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $log): bool
    {
        return false;
    }
}
