<?php

namespace App\Modules\Usulan\Models;

use App\Modules\Usulan\Enums\StatusUsulan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $usulan_id
 * @property StatusUsulan|null $dari
 * @property StatusUsulan $ke
 * @property int|null $user_id
 * @property string|null $catatan
 * @property CarbonInterface $created_at
 */
class RiwayatStatusUsulan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'riwayat_status_usulan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['dari' => StatusUsulan::class, 'ke' => StatusUsulan::class, 'created_at' => 'datetime'];
    }
}
