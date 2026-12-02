<?php

namespace App\Modules\Konten\Models;

use App\Modules\Konten\Support\MenuPublik;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->where('aktif', true)->orderBy('urutan');
    }
}
