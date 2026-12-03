<?php

namespace App\Modules\Sk\Models;

use App\Modules\Nominatif\Models\DaftarNominatif;
use App\Modules\Sk\Enums\JenisSk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $daftar_nominatif_id
 * @property JenisSk $jenis_sk
 * @property int $versi
 * @property string $nomor_sk
 * @property string $status
 * @property string|null $pesan_galat
 * @property string|null $path_docx
 * @property string|null $path_xlsx
 * @property string|null $path_pdf
 * @property bool $usang
 * @property string|null $path_sk_ttd
 * @property int $dibuat_oleh
 */
class DrafSk extends Model
{
    protected $table = 'draf_sk';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jenis_sk' => JenisSk::class, 'usang' => 'boolean'];
    }

    /** @return BelongsTo<DaftarNominatif, $this> */
    public function daftar(): BelongsTo
    {
        return $this->belongsTo(DaftarNominatif::class, 'daftar_nominatif_id');
    }
}
