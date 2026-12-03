<?php

namespace App\Modules\Verifikasi\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $rekap_kecamatan_id
 * @property string|null $path_draf
 * @property string|null $path_ttd
 * @property string|null $sidik_draf
 * @property string|null $sidik_ttd
 */
class BeritaAcara extends Model
{
    protected $table = 'berita_acara';

    protected $guarded = [];
}
