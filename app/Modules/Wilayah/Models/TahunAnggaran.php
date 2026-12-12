<?php

namespace App\Modules\Wilayah\Models;

use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tahun
 * @property bool $aktif
 * @property int|null $aktif_unik
 * @property CarbonInterface|null $created_at
 */
class TahunAnggaran extends Model
{
    protected $table = 'tahun_anggaran';

    protected $guarded = ['aktif_unik'];

    protected static function booted(): void
    {
        static::saving(function (self $t) {
            $t->aktif_unik = $t->aktif ? 1 : null;
        });
    }

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public static function aktif(): ?self
    {
        return self::where('aktif', true)->first();
    }

    /** Tahun anggaran sebelum tahun aktif sudah lewat: jadwal, kuota, nominal, dan parameternya tidak diubah lagi. */
    public static function pastikanBisaDiatur(int $tahunId): self
    {
        $tahun = self::find($tahunId) ?? throw new DomainException('Tahun anggaran tidak ditemukan.');
        $aktif = self::aktif();

        if ($aktif !== null && $tahun->tahun < $aktif->tahun) {
            throw new DomainException("Tahun anggaran {$tahun->tahun} sudah lewat; pengaturannya tidak dapat diubah lagi.");
        }

        return $tahun;
    }
}
