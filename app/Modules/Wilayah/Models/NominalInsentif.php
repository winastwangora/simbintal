<?php

namespace App\Modules\Wilayah\Models;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tahun_anggaran_id
 * @property ProgramInsentif $program
 * @property int $nominal rupiah
 */
class NominalInsentif extends Model
{
    protected $table = 'nominal_insentif';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['program' => ProgramInsentif::class, 'nominal' => 'integer'];
    }

    /** @return BelongsTo<TahunAnggaran, $this> */
    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }
}
