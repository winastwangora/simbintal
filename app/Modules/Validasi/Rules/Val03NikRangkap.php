<?php

namespace App\Modules\Validasi\Rules;

class Val03NikRangkap extends Val02NikGanda
{
    public function kode(): string
    {
        return 'VAL-03';
    }

    protected function programSama(): bool
    {
        return false;
    }

    protected function pesan(): string
    {
        return 'VAL-03: NIK ini sudah tercatat pada usulan program lain pada tahun anggaran ini (tidak boleh merangkap).';
    }
}
