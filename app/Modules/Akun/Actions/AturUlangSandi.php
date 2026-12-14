<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Support\AturanSandi;
use App\Modules\Akun\Support\BatasMasuk;
use App\Modules\Audit\Actions\CatatAudit;
use DomainException;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;

/** AUTH-05: token sekali pakai; sandi baru mengikuti SEC-01 dan semua sesi lama dicabut (AUTH-08). */
class AturUlangSandi
{
    public const GALAT_TOKEN = 'Tautan atur ulang tidak berlaku atau sudah kedaluwarsa. Minta tautan baru.';

    public function jalankan(string $surel, string $token, string $sandi, string $konfirmasi): void
    {
        $v = Validator::make(
            ['sandi' => $sandi, 'sandi_confirmation' => $konfirmasi],
            ['sandi' => ['required', 'confirmed', AturanSandi::aturan()]],
            ['sandi.confirmed' => 'Konfirmasi kata sandi tidak sama.'],
        );

        if ($v->fails()) {
            throw new DomainException((string) $v->errors()->first());
        }

        $user = User::where('email', $surel)->first();

        if (! $user instanceof User || ! $user->status->bolehAturUlangSandi()) {
            throw new DomainException(self::GALAT_TOKEN);
        }

        $status = Password::broker()->reset(
            ['email' => $surel, 'token' => $token, 'password' => $sandi],
            function (User $u, string $baru): void {
                $u->forceFill(['password' => $baru])->save();
                app(CabutSesi::class)->jalankan($u);
                BatasMasuk::bersihkan($u->email);
                app(CatatAudit::class)->jalankan('akun.atur_ulang_sandi', $u, null, null, $u->id);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw new DomainException(self::GALAT_TOKEN);
        }
    }
}
