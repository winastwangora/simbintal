<?php

namespace App\Modules\Sk\Enums;

use App\Modules\Wilayah\Enums\ProgramInsentif;

/** SK-02: Guru Ngaji memakai Keputusan Sekda; Pemulasaran Jenazah memakai Keputusan Bupati. */
enum JenisSk: string
{
    case KeputusanSekda = 'sekda';
    case KeputusanBupati = 'bupati';

    public static function untuk(ProgramInsentif $program): self
    {
        return $program === ProgramInsentif::GuruNgaji ? self::KeputusanSekda : self::KeputusanBupati;
    }

    public function label(): string
    {
        return match ($this) {
            self::KeputusanSekda => 'Keputusan Sekretaris Daerah',
            self::KeputusanBupati => 'Keputusan Bupati',
        };
    }
}
