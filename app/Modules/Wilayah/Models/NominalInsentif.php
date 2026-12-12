<?php

namespace App\Modules\Wilayah\Models;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use DomainException;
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

    /** Nominal rupiah yang sudah ditetapkan; galat bila belum ada, agar SK tidak terbit dengan Rp0. */
    public static function wajib(int $tahunId, ProgramInsentif $program): int
    {
        $nominal = (int) static::where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->value('nominal');

        if ($nominal <= 0) {
            throw new DomainException('Nominal insentif '.$program->label().' tahun anggaran ini belum ditetapkan. Atur di Pengaturan, Nominal insentif.');
        }

        return $nominal;
    }

    /** @return BelongsTo<TahunAnggaran, $this> */
    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }
}
