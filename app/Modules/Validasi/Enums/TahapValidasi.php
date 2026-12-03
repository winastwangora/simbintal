<?php

namespace App\Modules\Validasi\Enums;

/** Kapan aturan dijalankan (PRD 9): saat isian berubah, saat kirim, atau validasi massal oleh Admin. */
enum TahapValidasi: string
{
    case Input = 'input';
    case Kirim = 'kirim';
    case Massal = 'massal';
}
