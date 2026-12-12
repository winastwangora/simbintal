<?php

namespace App\Modules\Wilayah\Models;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tahun_anggaran_id
 * @property ProgramInsentif $program
 * @property TahapJadwal $tahap
 * @property CarbonInterface|null $diumumkan_pada
 * @property CarbonInterface $mulai
 * @property CarbonInterface $selesai
 */
class Jadwal extends Model
{
    protected $table = 'jadwal';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['program' => ProgramInsentif::class, 'tahap' => TahapJadwal::class, 'mulai' => 'datetime', 'selesai' => 'datetime', 'diumumkan_pada' => 'datetime'];
    }

    /** @return BelongsTo<TahunAnggaran, $this> */
    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    public function sedangBerlangsung(?CarbonInterface $saat = null): bool
    {
        $saat ??= now();

        return $saat->greaterThanOrEqualTo($this->mulai) && $saat->lessThanOrEqualTo($this->selesai);
    }
}
