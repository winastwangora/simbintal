<?php

namespace App\Modules\Akun\Support;

use Illuminate\Validation\Rules\Password;

/** SEC-01: minimal 10 karakter, huruf besar dan kecil, angka; opsional cek kebocoran. */
final class AturanSandi
{
    public static function aturan(): Password
    {
        $aturan = Password::min((int) config('simbintal.sandi.panjang_min'))->mixedCase()->numbers();

        return config('simbintal.sandi.cek_bocor') ? $aturan->uncompromised() : $aturan;
    }
}
