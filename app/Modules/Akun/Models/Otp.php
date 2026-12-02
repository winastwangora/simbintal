<?php

namespace App\Modules\Akun\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $tujuan_hmac
 * @property string $kanal
 * @property string $kode_hash
 * @property CarbonInterface $kedaluwarsa_pada
 * @property int $percobaan
 * @property CarbonInterface|null $created_at
 */
class Otp extends Model
{
    protected $table = 'otp';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['kedaluwarsa_pada' => 'datetime'];
    }
}
