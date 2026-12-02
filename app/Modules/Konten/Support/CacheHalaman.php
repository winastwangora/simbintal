<?php

namespace App\Modules\Konten\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Cache halaman publik. Seluruh entri memakai token versi; mengganti token membuat semua entri
 * lama tidak terbaca (kedaluwarsa sendiri lewat TTL). Tidak bergantung pada fitur tag cache.
 */
class CacheHalaman
{
    private const KUNCI_VERSI = 'halaman.versi';

    public static function aktif(): bool
    {
        return (bool) config('simbintal.cache_halaman.aktif');
    }

    public static function ttl(): int
    {
        return (int) config('simbintal.cache_halaman.ttl');
    }

    public static function segarkan(): void
    {
        Cache::forever(self::KUNCI_VERSI, (string) Str::ulid());
    }

    public static function kunci(Request $request): string
    {
        $query = $request->query();
        ksort($query);

        return 'halaman:'.Cache::get(self::KUNCI_VERSI, '0').':'.sha1($request->path().'?'.http_build_query($query));
    }
}
