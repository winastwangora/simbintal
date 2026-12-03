<?php

namespace App\Modules\Validasi\Models;

use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\StatusHasil;
use App\Modules\Validasi\Enums\TahapValidasi;
use App\Modules\Wilayah\Enums\TindakanAturan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $usulan_id
 * @property string $kode_aturan
 * @property TahapValidasi $tahap
 * @property StatusHasil $hasil
 * @property TindakanAturan $tindakan
 * @property string $pesan
 * @property CarbonInterface $dijalankan_pada
 */
class HasilValidasi extends Model
{
    protected $table = 'hasil_validasi';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tahap' => TahapValidasi::class, 'hasil' => StatusHasil::class, 'tindakan' => TindakanAturan::class, 'dijalankan_pada' => 'datetime'];
    }

    /** @return BelongsTo<Usulan, $this> */
    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class)->withoutGlobalScopes();
    }
}
