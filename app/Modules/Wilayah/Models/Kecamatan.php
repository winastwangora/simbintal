<?php

namespace App\Modules\Wilayah\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $kode_kemendagri
 * @property string $nama
 * @property bool $aktif
 * @property CarbonInterface|null $created_at
 */
class Kecamatan extends Model
{
    protected $table = 'kecamatan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /** @return HasMany<DesaKelurahan, $this> */
    public function desaKelurahan(): HasMany
    {
        return $this->hasMany(DesaKelurahan::class);
    }

    /** MD-01: wilayah yang sudah dipakai tidak boleh dihapus, hanya dinonaktifkan. */
    public function dipakai(): bool
    {
        return $this->desaKelurahan()->exists() || Pemakaian::wilayahDipakai('kecamatan', $this->getKey());
    }
}
