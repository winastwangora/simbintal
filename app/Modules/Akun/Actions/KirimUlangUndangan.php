<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Notifications\UndanganAktivasi;
use DomainException;

class KirimUlangUndangan
{
    public function jalankan(User $user): void
    {
        if ($user->status !== StatusAkun::MenungguAktivasi) {
            throw new DomainException('Undangan hanya untuk akun yang belum diaktivasi.');
        }

        $user->notify(new UndanganAktivasi);
    }
}
