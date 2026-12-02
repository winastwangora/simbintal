<?php

namespace App\Modules\Akun\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $keputusan
 * @property string|null $catatan
 * @property int|null $diverifikasi_oleh
 * @property CarbonInterface|null $created_at
 */
class VerifikasiAkun extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'verifikasi_akun';

    protected $guarded = [];
}
