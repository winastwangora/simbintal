<?php

namespace App\Modules\Usulan\Events;

use App\Modules\Usulan\Enums\StatusUsulan;

class StatusUsulanBerubah
{
    public function __construct(
        public readonly int $usulanId,
        public readonly ?StatusUsulan $dari,
        public readonly StatusUsulan $ke,
        public readonly ?int $penggunaId,
        public readonly ?string $catatan,
        public readonly bool $massal = false,
    ) {}
}
