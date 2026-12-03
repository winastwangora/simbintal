<?php

namespace App\Modules\Verifikasi\Exceptions;

use DomainException;

class KuotaPenuhException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Kuota desa/kelurahan untuk program ini sudah terpenuhi.');
    }
}
