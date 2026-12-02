<?php

namespace App\Modules\Wilayah\Models;

use App\Modules\Wilayah\Enums\JenisWilayah;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $kecamatan_id
 * @property string $kode_kemendagri
 * @property string $nama
 * @property JenisWilayah $jenis
 * @property string|null $latitude
 * @property string|null $longitude
 * @property bool $aktif
 * @property CarbonInterface|null $created_at
 */
class DesaKelurahan extends Model
{
    protected $table = 'desa_kelurahan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jenis' => JenisWilayah::class, 'aktif' => 'boolean'];
    }

    /** @return BelongsTo<Kecamatan, $this> */
    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function dipakai(): bool
    {
        return Pemakaian::wilayahDipakai('desa_kelurahan', $this->getKey());
    }
}
