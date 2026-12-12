<?php

namespace App\Modules\Akun\Models;

use App\Models\User;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Support\DibatasiWilayah;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Data diri pemohon. Atribut pribadi terenkripsi; pencarian lewat kolom *_hmac. Operator desa hanya melihat
 * pemohon di desanya, pemohon hanya dirinya sendiri (WilayahScope).
 *
 * @property int $id
 * @property string $ulid
 * @property int $user_id
 * @property string $nik
 * @property string $nik_hmac
 * @property string|null $kk
 * @property string|null $kk_hmac
 * @property string|null $alamat
 * @property int $desa_kelurahan_id
 * @property ProgramInsentif $program
 * @property string|null $rekening_bjb
 * @property string|null $npwp
 * @property string|null $ktp_path
 * @property CarbonInterface|null $tanggal_lahir
 * @property CarbonInterface|null $created_at
 */
class Pemohon extends Model
{
    use DibatasiWilayah, HasUlids;

    protected $table = 'pemohon';

    protected $guarded = [];

    /** @return array<string, string> */
    protected static function wilayahKolom(): array
    {
        return ['desa' => 'desa_kelurahan_id', 'pemohon' => 'user_id'];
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
        return [
            'nik' => 'encrypted',
            'kk' => 'encrypted',
            'alamat' => 'encrypted',
            'rekening_bjb' => 'encrypted',
            'npwp' => 'encrypted',
            'tanggal_lahir' => 'date',
            'program' => ProgramInsentif::class,
        ];
    }

    /** SEC-04: tampilan tersamar bawaan, 6 digit depan dan 4 belakang (O-05, usulan). */
    public function nikTersamar(): string
    {
        $nik = (string) $this->nik;

        return strlen($nik) === 16 ? substr($nik, 0, 6).str_repeat('*', 6).substr($nik, -4) : str_repeat('*', strlen($nik));
    }

    public function kkTersamar(): ?string
    {
        $kk = (string) $this->kk;

        return $kk === '' ? null : '**** '.substr($kk, -4);
    }

    /** @return BelongsTo<User, $this> */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withoutGlobalScopes();
    }

    /** @return BelongsTo<DesaKelurahan, $this> */
    public function desaKelurahan(): BelongsTo
    {
        return $this->belongsTo(DesaKelurahan::class);
    }

    /** Tanggal lahir dari digit 7 sampai 12 NIK (DDMMYY; tanggal perempuan ditambah 40). */
    public static function tanggalLahirDariNik(string $nik): ?Carbon
    {
        if (preg_match('/^\d{6}(\d{2})(\d{2})(\d{2})\d{4}$/', $nik, $m) !== 1) {
            return null;
        }

        $hari = (int) $m[1] > 40 ? (int) $m[1] - 40 : (int) $m[1];
        $tahun = (int) $m[3] > (int) now()->format('y') ? 1900 + (int) $m[3] : 2000 + (int) $m[3];

        return checkdate((int) $m[2], $hari, $tahun) ? Carbon::create($tahun, (int) $m[2], $hari)->startOfDay() : null;
    }

    public function tanggalLahir(): ?Carbon
    {
        return $this->tanggal_lahir !== null ? Carbon::instance($this->tanggal_lahir) : self::tanggalLahirDariNik($this->nik);
    }
}
