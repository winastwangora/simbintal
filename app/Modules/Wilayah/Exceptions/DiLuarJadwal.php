<?php

namespace App\Modules\Wilayah\Exceptions;

use DomainException;

/** Aksi dicoba di luar jadwal tahapnya (MD-07). */
class DiLuarJadwal extends DomainException {}
