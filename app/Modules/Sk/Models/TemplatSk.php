<?php

namespace App\Modules\Sk\Models;

use App\Modules\Sk\Enums\JenisSk;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property JenisSk $jenis_sk
 * @property string $format
 * @property int $versi
 * @property string $path
 * @property bool $aktif
 * @property int $diunggah_oleh
 */
class TemplatSk extends Model
{
    protected $table = 'templat_sk';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jenis_sk' => JenisSk::class, 'aktif' => 'boolean'];
    }
}
