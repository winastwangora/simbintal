<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Support\AturanSandi;
use App\Modules\Audit\Actions\CatatAudit;
use DomainException;
use Illuminate\Support\Facades\Validator;

/** Dipakai sekali: setelah aktif, status bukan lagi menunggu_aktivasi sehingga tautan tak berlaku lagi (AUTH-12). */
class AktifkanAkun
{
    public function jalankan(User $user, string $sandi, string $konfirmasi): User
    {
        if ($user->status !== StatusAkun::MenungguAktivasi) {
            throw new DomainException('Tautan aktivasi sudah dipakai atau tidak berlaku.');
        }

        $v = Validator::make(
            ['sandi' => $sandi, 'sandi_confirmation' => $konfirmasi],
            ['sandi' => ['required', 'confirmed', AturanSandi::aturan()]],
            ['sandi.confirmed' => 'Konfirmasi kata sandi tidak sama.'],
        );

        if ($v->fails()) {
            throw new DomainException((string) $v->errors()->first());
        }

        $user->forceFill(['password' => $sandi, 'status' => StatusAkun::Aktif, 'email_verified_at' => now()])->save();

        app(CatatAudit::class)->jalankan('akun.aktivasi', $user, null, ['status' => 'aktif'], $user->id);

        return $user;
    }
}
