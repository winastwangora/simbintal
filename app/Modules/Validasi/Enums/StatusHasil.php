<?php

namespace App\Modules\Validasi\Enums;

/** US-7.3: lolos, ditandai, diblokir, atau perlu pemeriksaan manusia (VAL-P3). */
enum StatusHasil: string
{
    case Lolos = 'lolos';
    case Ditandai = 'ditandai';
    case Diblokir = 'diblokir';
    case PerluManusia = 'perlu_manusia';

    public function label(): string
    {
        return match ($this) {
            self::Lolos => 'Lolos',
            self::Ditandai => 'Ditandai',
            self::Diblokir => 'Diblokir',
            self::PerluManusia => 'Perlu pemeriksaan petugas',
        };
    }
}
