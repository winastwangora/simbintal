<?php

namespace App\Models;

use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Notifications\TautanAturUlangSandi;
use App\Modules\Akun\Support\PeranPetugas;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string|null $ulid
 * @property string $name
 * @property string $email
 * @property string|null $no_ponsel
 * @property StatusAkun $status
 * @property string|null $wilayah_type
 * @property int|null $wilayah_id
 * @property CarbonInterface|null $last_login_at
 * @property CarbonInterface|null $email_verified_at
 * @property int $versi_sesi
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;

    /** Selaras dengan default kolom; akun pemohon/petugas menetapkan status eksplisit. */
    protected $attributes = ['status' => 'aktif', 'versi_sesi' => 0];

    /** AUTH-05: tautan atur ulang memakai halaman SIMBINTAL, bukan templat bawaan framework. */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new TautanAturUlangSandi((string) $token));
    }

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            $user->ulid ??= (string) Str::ulid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    /** @return HasOne<Pemohon, $this> */
    public function pemohon(): HasOne
    {
        return $this->hasOne(Pemohon::class)->withoutGlobalScopes();
    }

    /** Panel /admin hanya untuk Admin Kesra (PRD 4). */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->hasRole('admin_kesra') && $this->status->bolehMasuk();
    }

    /** AUTH-03: peran yang wajib 2FA TOTP. */
    public function wajibDuaFaktor(): bool
    {
        return $this->hasAnyRole(PeranPetugas::WAJIB_DUA_FAKTOR);
    }

    public function punyaDuaFaktor(): bool
    {
        return filled($this->getAppAuthenticationSecret());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => StatusAkun::class,
            'versi_sesi' => 'integer',
        ];
    }
}
