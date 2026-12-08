<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mencabut sesi pengguna (AUTH-08). Versi sesi pengguna dinaikkan sehingga PastikanAkunAktif menolak sesi lama
 * di driver apa pun (Redis tidak dapat dicari per pengguna); pada driver database baris sesi juga dihapus.
 * Token "ingat saya" selalu diganti. Token API (Sanctum) ikut dicabut.
 */
class CabutSesi
{
    public function jalankan(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        }

        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $user->increment('versi_sesi');

        $user->tokens()->delete();
    }
}
