<?php

namespace App\Modules\Verifikasi\Models;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $kecamatan_id
 * @property int $tahun_anggaran_id
 * @property ProgramInsentif $program
 * @property string $status
 * @property int|null $ditutup_oleh
 * @property CarbonInterface|null $ditutup_pada
 */
class RekapKecamatan extends Model
{
    protected $table = 'rekap_kecamatan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['program' => ProgramInsentif::class, 'ditutup_pada' => 'datetime'];
    }

    public function ditutup(): bool
    {
        return $this->status === 'ditutup';
    }

    /** @return HasOne<BeritaAcara, $this> */
    public function beritaAcara(): HasOne
    {
        return $this->hasOne(BeritaAcara::class);
    }
}
