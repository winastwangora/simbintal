<?php

namespace App\Modules\Usulan\Models;

use App\Models\User;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use App\Modules\Wilayah\Support\DibatasiWilayah;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ulid
 * @property string|null $nomor
 * @property int $pemohon_id
 * @property int $user_id
 * @property ProgramInsentif $program
 * @property int $tahun_anggaran_id
 * @property int $desa_kelurahan_id
 * @property int $kecamatan_id
 * @property StatusUsulan $status
 * @property string|null $kembali_ke_jenjang
 * @property array<string, mixed>|null $data_program
 * @property bool $terpilih_desa
 * @property CarbonInterface|null $dikirim_pada
 * @property CarbonInterface|null $updated_at
 */
class Usulan extends Model
{
    use DibatasiWilayah, HasUlids;

    protected $table = 'usulan';

    protected $guarded = [];

    /** @return array<string, string> */
    protected static function wilayahKolom(): array
    {
        return ['kecamatan' => 'kecamatan_id', 'desa' => 'desa_kelurahan_id', 'pemohon' => 'user_id'];
    }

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
        return ['program' => ProgramInsentif::class, 'status' => StatusUsulan::class, 'data_program' => 'array', 'terpilih_desa' => 'boolean', 'dikirim_pada' => 'datetime'];
    }

    /** @return BelongsTo<Pemohon, $this> */
    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(Pemohon::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<User, $this> */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<TahunAnggaran, $this> */
    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    /** @return BelongsTo<DesaKelurahan, $this> */
    public function desaKelurahan(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class);
    }

    /** @return HasMany<Berkas, $this> */
    public function berkas(): HasMany
    {
        return $this->hasMany(Berkas::class);
    }

    /** @return HasMany<Pernyataan, $this> */
    public function pernyataan(): HasMany
    {
        return $this->hasMany(Pernyataan::class);
    }

    /** @return HasMany<RiwayatStatusUsulan, $this> */
    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatStatusUsulan::class);
    }

    /** Nomor usulan untuk cek status publik, mis. GN-2027-0001234; unik karena memakai id. */
    public static function nomorUntuk(self $usulan): string
    {
        $awalan = $usulan->program === ProgramInsentif::PemulasaranJenazah ? 'PJ' : 'GN';

        return sprintf('%s-%d-%07d', $awalan, (int) TahunAnggaran::whereKey($usulan->tahun_anggaran_id)->value('tahun'), $usulan->id);
    }
}
