<?php

namespace App\Modules\Wilayah\Enums;

/** VAL-P1: tindakan bila aturan gagal. */
enum TindakanAturan: string
{
    case Blokir = 'blokir';
    case Tandai = 'tandai';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::Blokir => 'Blokir (usulan tidak dapat dikirim)',
            self::Tandai => 'Tandai (diteruskan dengan penanda)',
            self::Nonaktif => 'Nonaktif (aturan tidak dijalankan)',
        };
    }

    /** @return array<string, string> */
    public static function opsi(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
