<?php

namespace App\Modules\Wilayah\Models;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $desa_kelurahan_id
 * @property int $tahun_anggaran_id
 * @property ProgramInsentif $program
 * @property int|null $jumlah null = tidak dibatasi
 * @property int $terpilih
 */
class Kuota extends Model
{
    protected $table = 'kuota';

    protected $guarded = ['terpilih'];

    protected function casts(): array
    {
        return ['program' => ProgramInsentif::class, 'jumlah' => 'integer', 'terpilih' => 'integer'];
    }

    /** @return BelongsTo<DesaKelurahan, $this> */
    public function desaKelurahan(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class);
    }

    /** @return BelongsTo<TahunAnggaran, $this> */
    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    public function penuh(): bool
    {
        return $this->jumlah !== null && $this->terpilih >= $this->jumlah;
    }

    /** Sisa kuota; null = tidak dibatasi. */
    public function sisa(): ?int
    {
        return $this->jumlah === null ? null : max(0, $this->jumlah - $this->terpilih);
    }
}
