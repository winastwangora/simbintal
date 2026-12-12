<?php

namespace App\Modules\Usulan\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nama_berkas
 * @property string $path
 * @property string $status
 * @property int $total
 * @property int $berhasil
 * @property list<array{baris: int, nik: string, pesan: string}>|null $anomali
 * @property string|null $pesan_galat
 * @property int|null $dibuat_oleh
 * @property CarbonInterface|null $selesai_pada
 */
class ImporPenerima extends Model
{
    protected $table = 'impor_penerima';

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
