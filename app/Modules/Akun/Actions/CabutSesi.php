<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mencabut sesi pengguna (AUTH-08). Pada driver database baris sesi dihapus; pada driver lain (Redis)
 * sesi tidak dapat dicari per pengguna sehingga PastikanAkunAktif yang menolaknya pada permintaan berikut.
 * Token "ingat saya" selalu diganti. Token API (Sanctum) dicabut bila paketnya sudah dipasang (Tahap 2).
 */
class CabutSesi
{
    public function jalankan(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        }

        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (method_exists($user, 'tokens')) {
            $user->tokens()->delete();
        }
    }
}
