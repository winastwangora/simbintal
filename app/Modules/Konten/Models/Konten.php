<?php

namespace App\Modules\Konten\Models;

use App\Modules\Konten\Enums\StatusKonten;
use App\Modules\Konten\Enums\TipeKonten;
use App\Modules\Konten\Events\KontenDiubah;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $ulid
 * @property TipeKonten $tipe
 * @property string $judul
 * @property string $slug
 * @property string|null $ringkasan
 * @property string|null $isi
 * @property StatusKonten $status
 * @property CarbonInterface|null $terbit_pada
 * @property string|null $alasan_turun
 * @property int|null $penulis_id
 * @property int|null $peninjau_id
 * @property int|null $gambar_utama_id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class Konten extends Model
{
    use HasUlids, SoftDeletes;

    protected $table = 'konten';

    protected $guarded = [];

    protected static function booted(): void
    {
        $segarkan = fn () => event(new KontenDiubah);
        static::deleted($segarkan);
        static::restored($segarkan);
    }

    /** @return list<string> */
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

    /** @return BelongsTo<Media, $this> */
    public function gambarUtama(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'gambar_utama_id');
    }

    /** @return HasMany<KontenVersi, $this> */
    public function versi(): HasMany
    {
        return $this->hasMany(KontenVersi::class)->latest('id');
    }

    /**
     * Konten yang boleh tampil di website publik.
     *
     * @param  Builder<Konten>  $q
     * @return Builder<Konten>
     */
    public function scopeTayang(Builder $q): Builder
    {
        return $q->where('status', StatusKonten::Terbit->value)
            ->where(fn ($w) => $w->whereNull('terbit_pada')->orWhere('terbit_pada', '<=', now()));
    }

    /**
     * @param  Builder<Konten>  $q
     * @return Builder<Konten>
     */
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
