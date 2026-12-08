<?php

namespace App\Modules\Akun\Support;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Akun terkunci sementara setelah terlalu banyak kegagalan masuk dari alamat mana pun (rancangan: status Terkunci,
 * dibuka lewat atur ulang kata sandi). Batas per surel+IP di MasukController tetap berlaku.
 */
final class BatasMasuk
{
    public const MAKS_GAGAL = 10;

    public const JEDA_DETIK = 900;

    public static function kunci(string $surel): string
    {
        return 'masuk-akun:'.hash('sha256', strtolower(trim($surel)));
    }

    public static function terkunci(string $surel): bool
    {
        return RateLimiter::tooManyAttempts(self::kunci($surel), self::MAKS_GAGAL);
    }

    public static function gagal(string $surel): void
    {
        RateLimiter::hit(self::kunci($surel), self::JEDA_DETIK);
    }

    public static function bersihkan(string $surel): void
    {
        RateLimiter::clear(self::kunci($surel));
    }

    public static function sisaMenit(string $surel): int
    {
        return max(1, (int) ceil(RateLimiter::availableIn(self::kunci($surel)) / 60));
    }
}
