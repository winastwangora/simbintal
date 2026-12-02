<?php

namespace App\Modules\Konten\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'menu';

    protected $guarded = [];

    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->where('aktif', true)->orderBy('urutan');
    }
}
