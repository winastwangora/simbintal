<?php

namespace App\Modules\Akun\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/** AUTH-08: sesi baru menyimpan versi sesi pengguna saat masuk; PastikanAkunAktif menolak versi yang sudah dicabut. */
class CatatVersiSesi
{
    public function handle(Login $event): void
    {
        $request = request();

        if ($event->user instanceof User && $request->hasSession()) {
            $request->session()->put('versi_sesi', $event->user->versi_sesi);
        }
    }
}
