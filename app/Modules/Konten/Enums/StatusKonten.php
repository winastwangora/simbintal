<?php

namespace App\Modules\Konten\Enums;

enum StatusKonten: string
{
    case Draf = 'draf';
    case MenungguTinjauan = 'menunggu_tinjauan';
    case Terjadwal = 'terjadwal';
    case Terbit = 'terbit';
    case Turun = 'turun';
    case Arsip = 'arsip';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::MenungguTinjauan => 'Menunggu tinjauan',
            self::Terjadwal => 'Terjadwal',
            self::Terbit => 'Terbit',
            self::Turun => 'Diturunkan',
            self::Arsip => 'Arsip',
        };
    }
}
