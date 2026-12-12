<?php

namespace App\Modules\Sk\Support;

use DomainException;

/** Kegagalan layanan luar (mis. Gotenberg) yang layak dicoba ulang oleh antrean. */
class GagalSementara extends DomainException {}
