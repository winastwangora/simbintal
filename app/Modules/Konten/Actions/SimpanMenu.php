<?php

namespace App\Modules\Konten\Actions;

use App\Modules\Konten\Models\Menu;
use DomainException;

class SimpanMenu
{
    /**
     * Menu maksimal 2 level (CMS-03).
     *
     * @param  array{label: string, url: string, parent_id?: int|null, urutan?: int|null, aktif?: bool|null}  $data
     */
    public function jalankan(array $data, ?Menu $menu = null): Menu
    {
        $parentId = $data['parent_id'] ?? null;

        if (! preg_match('#^(/|https?://)#i', $data['url'])) {
            throw new DomainException('URL menu harus diawali / atau http(s)://.');
        }

        if ($parentId !== null) {
            if ($menu !== null && $menu->getKey() === $parentId) {
                throw new DomainException('Menu tidak boleh menjadi induk dirinya sendiri.');
            }

            if (! Menu::levelValid($parentId)) {
                throw new DomainException('Menu hanya boleh dua tingkat.');
            }

            if ($menu !== null && Menu::where('parent_id', $menu->getKey())->exists()) {
                throw new DomainException('Menu yang memiliki submenu tidak dapat dijadikan submenu.');
            }
        }

        $atribut = [
            'label' => $data['label'],
            'url' => $data['url'],
            'parent_id' => $parentId,
            'urutan' => $data['urutan'] ?? 0,
            'aktif' => $data['aktif'] ?? true,
        ];

        if ($menu === null) {
            return Menu::create($atribut);
        }

        $menu->update($atribut);

        return $menu;
    }
}
