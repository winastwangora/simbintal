<?php

namespace App\Modules\Usulan\Models;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * BPMN 01.3: penerima insentif tahun sebelumnya (dari impor), dicocokkan lewat indeks HMAC NIK; NIK tidak disimpan.
 *
 * @property int $id
 * @property int $tahun
 * @property ProgramInsentif $program
 * @property string $nik_hmac
 * @property string $nama
 * @property int $desa_kelurahan_id
 * @property int|null $nominal
 */
class PenerimaTahunLalu extends Model
{
    protected $table = 'penerima_tahun_lalu';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['program' => ProgramInsentif::class];
    }

    /** @return BelongsTo<DesaKelurahan, $this> */
    public function desaKelurahan(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class);
    }
}
