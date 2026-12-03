<?php

namespace App\Modules\Laporan\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property int $tahun_anggaran_id
 * @property string|null $program
 * @property string $format
 * @property string $status
 * @property int|null $jumlah
 * @property string|null $path
 * @property string|null $pesan_galat
 */
class EksporLaporan extends Model
{
    protected $table = 'ekspor_laporan';

    protected $guarded = [];
}
