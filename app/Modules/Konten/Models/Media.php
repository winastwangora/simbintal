<?php

namespace App\Modules\Konten\Models;

use App\Modules\Konten\Events\MediaDiubah;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $ulid
 * @property string $nama
 * @property string $alt
 * @property string $disk
 * @property int $lebar
 * @property int $tinggi
 * @property int $ukuran_asli
 * @property list<array{lebar: int, tinggi: int, path: string}> $varian
 * @property int|null $dibuat_oleh
 * @property CarbonInterface|null $created_at
 */
class Media extends Model
{
    use HasUlids;

    protected $table = 'media';

    protected $guarded = [];

    protected static function booted(): void
    {
        $segarkan = fn () => event(new MediaDiubah);
        static::saved($segarkan);
        static::deleted($segarkan);
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return ['varian' => 'array'];
    }

    /** URL varian terkecil yang lebarnya >= $lebar; bila tidak ada, varian terbesar. */
    public function url(?int $lebar = null): string
    {
        $varian = collect($this->varian)->sortBy('lebar')->values();
        $pilih = $lebar === null
            ? $varian->last()
            : ($varian->first(fn (array $v) => $v['lebar'] >= $lebar) ?? $varian->last());

        return Storage::disk($this->disk)->url($pilih['path']);
    }

    public function srcset(): string
    {
        return collect($this->varian)
            ->sortBy('lebar')
            ->map(fn (array $v) => Storage::disk($this->disk)->url($v['path']).' '.$v['lebar'].'w')
            ->implode(', ');
    }

    public function hapusBerkas(): void
    {
        Storage::disk($this->disk)->deleteDirectory('media/'.$this->ulid);
    }
}
