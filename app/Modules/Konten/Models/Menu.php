<?php

namespace App\Modules\Konten\Models;

use App\Modules\Konten\Support\MenuPublik;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $label
 * @property string $url
 * @property int $urutan
 * @property bool $aktif
 */
class Menu extends Model
{
    protected $table = 'menu';

    protected $guarded = [];

    protected static function booted(): void
    {
        $lupa = fn () => MenuPublik::lupakan();
        static::saved($lupa);
        static::deleted($lupa);
    }

    /** Menu maksimal 2 level (CMS-03). */
    public static function levelValid(?int $parentId): bool
    {
        return $parentId === null || self::whereKey($parentId)->whereNull('parent_id')->exists();
    }

    /** @return HasMany<Menu, $this> */
    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->where('aktif', true)->orderBy('urutan');
    }

    /** @return BelongsTo<Menu, $this> */
    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }
}
