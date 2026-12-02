<?php

namespace App\Modules\Usulan\Models;

use App\Modules\Usulan\Enums\JenisPernyataan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $usulan_id
 * @property JenisPernyataan $jenis
 * @property string $versi_teks
 * @property CarbonInterface $disetujui_pada
 * @property string|null $ip
 */
class Pernyataan extends Model
{
    protected $table = 'pernyataan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jenis' => JenisPernyataan::class, 'disetujui_pada' => 'datetime'];
    }
}
