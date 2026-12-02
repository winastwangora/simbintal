<?php

namespace App\Modules\Wilayah\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nama_berkas
 * @property string $path
 * @property string $status
 * @property int $total
 * @property int $berhasil
 * @property int $kecamatan_baru
 * @property int $desa_baru
 * @property int $diperbarui
 * @property list<array{baris: int, kode: string, pesan: string}>|null $anomali
 * @property string|null $pesan_galat
 * @property int|null $dibuat_oleh
 * @property CarbonInterface|null $selesai_pada
 * @property CarbonInterface|null $created_at
 */
class ImporWilayah extends Model
{
    protected $table = 'impor_wilayah';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['anomali' => 'array', 'selesai_pada' => 'datetime'];
    }

    public function jumlahAnomali(): int
    {
        return count($this->anomali ?? []);
    }
}
