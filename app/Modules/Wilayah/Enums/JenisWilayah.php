<?php

namespace App\Modules\Wilayah\Enums;

enum JenisWilayah: string
{
    case Desa = 'desa';
    case Kelurahan = 'kelurahan';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
