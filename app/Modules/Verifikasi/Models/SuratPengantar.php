<?php

namespace App\Modules\Verifikasi\Models;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $desa_kelurahan_id
 * @property int $tahun_anggaran_id
 * @property ProgramInsentif $program
 * @property string|null $path_draf
 * @property string|null $path_ttd
 * @property string|null $sidik_draf
 * @property string|null $sidik_ttd
 * @property CarbonInterface|null $diajukan_pada
 */
class SuratPengantar extends Model
{
    protected $table = 'surat_pengantar';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['program' => ProgramInsentif::class, 'diajukan_pada' => 'datetime'];
    }
}
