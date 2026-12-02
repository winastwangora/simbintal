<?php

namespace App\Modules\Konten\Support;

use App\Modules\Konten\Models\Menu;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * @phpstan-type ItemMenu array{label: string, url: string, anak: list<array{label: string, url: string}>}
 */
class MenuPublik
{
    public const KUNCI = 'menu.publik';

    private const BAWAAN = [
        ['Beranda', '/'], ['Profil', '/profil'], ['Program', '/program'], ['Layanan', '/layanan'],
        ['Berita', '/berita'], ['Agenda', '/agenda'], ['Galeri', '/galeri'], ['Unduhan', '/unduhan'],
    ];

    /** @return list<ItemMenu> */
    public static function pohon(): array
    {
        try {
            return Cache::remember(self::KUNCI, 600, fn () => self::muat());
        } catch (Throwable) {
            return self::bawaan();
        }
    }

    public static function lupakan(): void
    {
        Cache::forget(self::KUNCI);
    }

    /** @return list<ItemMenu> */
    private static function muat(): array
    {
        $induk = Menu::whereNull('parent_id')->where('aktif', true)->orderBy('urutan')->with('anak')->get();

        if ($induk->isEmpty()) {
            return self::bawaan();
        }

        $hasil = [];

        foreach ($induk as $m) {
            $anak = [];
            foreach ($m->anak as $a) {
                $anak[] = ['label' => $a->label, 'url' => $a->url];
            }

            $hasil[] = ['label' => $m->label, 'url' => $m->url, 'anak' => $anak];
        }

        return $hasil;
    }

    /** @return list<ItemMenu> */
    private static function bawaan(): array
    {
        return array_map(fn (array $m) => ['label' => $m[0], 'url' => $m[1], 'anak' => []], self::BAWAAN);
    }
}
