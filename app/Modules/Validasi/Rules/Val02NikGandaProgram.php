<?php

namespace App\Modules\Validasi\Rules;

class Val02NikGandaProgram extends Val02NikGanda
{
    public function kode(): string
    {
        return 'VAL-02';
    }

    protected function programSama(): bool
    {
        return true;
    }

    protected function pesan(): string
    {
        return 'VAL-02: NIK ini sudah tercatat pada usulan lain di program yang sama pada tahun anggaran ini.';
    }
}
