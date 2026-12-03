<?php

namespace App\Modules\Nominatif\Models;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    /** @return BelongsTo<TahunAnggaran, $this> */
    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }
}
