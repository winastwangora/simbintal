<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use Illuminate\Support\Facades\Password;

/**
 * AUTH-05: mengirim tautan atur ulang. Hasilnya tidak pernah membedakan surel yang terdaftar dan yang tidak
 * (anti-enumerasi); hanya akun yang boleh masuk atau masih menunggu OTP yang benar-benar menerima surel.
 */
class MintaAturUlangSandi
{
    public const PESAN = 'Jika surel terdaftar, tautan atur ulang kata sandi telah dikirim. Periksa kotak masuk Anda.';

    public function jalankan(string $surel): void
    {
        $user = User::where('email', $surel)->first();

        if (! $user instanceof User || ! $user->status->bolehAturUlangSandi()) {
            return;
        }

        $status = Password::broker()->sendResetLink(['email' => $surel]);

        if ($status === Password::RESET_LINK_SENT) {
            app(CatatAudit::class)->jalankan('akun.minta_atur_ulang_sandi', $user, null, null, $user->id);
        }
    }
}
