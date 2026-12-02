<?php

namespace App\Modules\Akun\Listeners;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use Illuminate\Auth\Events\Login;

/** AUTH-09: tanggal login terakhir untuk tinjauan akses; login berhasil juga tercatat di audit. */
class CatatLoginTerakhir
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        app(CatatAudit::class)->jalankan('akun.masuk', $user, null, null, $user->getKey());
    }
}
