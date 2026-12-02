<?php

namespace App\Modules\Usulan\Models;

use App\Modules\Usulan\Enums\JenisBerkas;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $ulid
 * @property int $usulan_id
 * @property JenisBerkas $jenis
 * @property string $path
 * @property string $mime
 * @property int $ukuran
 * @property string $sha256
 */
class Berkas extends Model
{
    use HasUlids;

    protected $table = 'berkas';

    protected $guarded = [];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected function casts(): array
    {
        return ['jenis' => JenisBerkas::class];
    }

    /** @return BelongsTo<Usulan, $this> */
    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class);
    }
}
