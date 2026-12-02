<?php

namespace App\Modules\Konten\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $konten_id
 * @property string $judul
 * @property string|null $isi
 * @property int|null $dibuat_oleh
 * @property CarbonInterface|null $created_at
 */
class KontenVersi extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'konten_versi';

    protected $guarded = [];
}
