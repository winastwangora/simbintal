<?php

namespace App\Modules\Verifikasi\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $usulan_id
 * @property string $jenjang
 * @property int $user_id
 * @property string $keputusan
 * @property string|null $catatan
 * @property bool $berlaku
 * @property CarbonInterface|null $created_at
 */
class KeputusanVerifikasi extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'keputusan_verifikasi';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['berlaku' => 'boolean', 'created_at' => 'datetime'];
    }
}
