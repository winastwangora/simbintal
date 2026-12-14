<?php

namespace App\Modules\Wilayah\Models;

use App\Modules\Validasi\Support\KatalogAturan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TindakanAturan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $tahun_anggaran_id
 * @property ProgramInsentif $program
 * @property string $kode_aturan
 * @property array<string, mixed>|null $nilai
 * @property TindakanAturan $tindakan
 */
class ParameterAturan extends Model
{
    protected $table = 'parameter_aturan';

    protected $guarded = [];

    protected static function booted(): void
    {
        $lupa = fn (self $p) => Cache::forget(self::kunci($p->tahun_anggaran_id, $p->program));
        static::saved($lupa);
        static::deleted($lupa);
    }

    protected function casts(): array
    {
        return ['program' => ProgramInsentif::class, 'tindakan' => TindakanAturan::class, 'nilai' => 'array'];
    }

    /** @return BelongsTo<TahunAnggaran, $this> */
    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    private static function kunci(int $tahunId, ProgramInsentif $program): string
    {
        return "parameter_aturan:baris:{$tahunId}:{$program->value}";
    }

    /**
     * Parameter aktif (tindakan bukan nonaktif) per kode aturan, di-cache per tahun anggaran dan program.
     * Kode yang belum diatur Admin memakai tindakan bawaan katalog.
     *
     * @return Collection<string, self>
     */
    public static function aktif(int $tahunId, ProgramInsentif $program): Collection
    {
        /** @var list<array<string, mixed>> $baris */
        $baris = Cache::remember(
            self::kunci($tahunId, $program),
            600,
            fn () => self::where('tahun_anggaran_id', $tahunId)->where('program', $program->value)->get()->map(fn (self $p) => $p->getAttributes())->values()->all(),
        );

        $semua = self::hydrate($baris)->keyBy('kode_aturan')->all();

        foreach (KatalogAturan::kode() as $kode) {
            $semua[$kode] ??= new self([
                'tahun_anggaran_id' => $tahunId,
                'program' => $program,
                'kode_aturan' => $kode,
                'tindakan' => KatalogAturan::tindakanBawaan($kode, $program),
                'nilai' => KatalogAturan::nilaiBawaan($kode),
            ]);
        }

        return collect($semua)->reject(fn (self $p) => $p->tindakan === TindakanAturan::Nonaktif);
    }
}
