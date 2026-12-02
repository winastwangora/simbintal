<?php

namespace App\Modules\Konten\Models;

use App\Modules\Konten\Enums\StatusKonten;
use App\Modules\Konten\Enums\TipeKonten;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Konten extends Model
{
    use HasUlids, SoftDeletes;

    protected $table = 'konten';

    protected $guarded = [];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'tipe' => TipeKonten::class,
            'status' => StatusKonten::class,
            'terbit_pada' => 'datetime',
        ];
    }

    public function versi(): HasMany
    {
        return $this->hasMany(KontenVersi::class)->latest('id');
    }

    /** Konten yang boleh tampil di website publik. */
    public function scopeTayang(Builder $q): Builder
    {
        return $q->where('status', StatusKonten::Terbit->value)
            ->where(fn ($w) => $w->whereNull('terbit_pada')->orWhere('terbit_pada', '<=', now()));
    }

    public function scopeCari(Builder $q, string $kata): Builder
    {
        $kata = trim($kata);

        if (DB::getDriverName() === 'mysql') {
            return $q->whereRaw('MATCH(judul, isi) AGAINST (? IN NATURAL LANGUAGE MODE)', [$kata]);
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $kata).'%';

        return $q->where(fn ($w) => $w->where('judul', 'like', $like)->orWhere('isi', 'like', $like));
    }
}
