<?php

namespace App\Modules\Nominatif\Models;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tahun_anggaran_id
 * @property ProgramInsentif $program
 * @property bool $terkunci
 * @property int|null $dikunci_oleh
 * @property CarbonInterface|null $dikunci_pada
 * @property CarbonInterface|null $validasi_massal_pada
 */
class DaftarNominatif extends Model
{
    protected $table = 'daftar_nominatif';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['program' => ProgramInsentif::class, 'terkunci' => 'boolean', 'dikunci_pada' => 'datetime', 'validasi_massal_pada' => 'datetime'];
    }
}
