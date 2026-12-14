<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Support\AturanSandi;
use App\Modules\Audit\Actions\CatatAudit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Feedback QA No. 10: pengguna yang sudah masuk mengubah sandinya sendiri dengan sandi lama; sesi di perangkat lain dicabut. */
class UbahSandi
{
    public const MAKS_SALAH = 5;

    /** @throws ValidationException */
    public function jalankan(User $user, string $sandiLama, string $sandi, string $konfirmasi): void
    {
        $kunci = 'ubah-sandi:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_SALAH)) {
            throw ValidationException::withMessages(['sandi_lama' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.']);
        }

        if ($sandiLama === '' || ! Hash::check($sandiLama, $user->password)) {
            RateLimiter::hit($kunci, 900);

            throw ValidationException::withMessages(['sandi_lama' => 'Kata sandi lama salah.']);
        }

        RateLimiter::clear($kunci);

        Validator::make(
            ['sandi' => $sandi, 'sandi_confirmation' => $konfirmasi],
            ['sandi' => ['required', 'confirmed', AturanSandi::aturan()]],
            ['sandi.required' => 'Kata sandi baru wajib diisi.', 'sandi.confirmed' => 'Konfirmasi kata sandi tidak sama.'],
            ['sandi' => 'Kata sandi baru'],
        )->validate();

        if (Hash::check($sandi, $user->password)) {
            throw ValidationException::withMessages(['sandi' => 'Kata sandi baru harus berbeda dari kata sandi lama.']);
        }

        $user->forceFill(['password' => $sandi])->save();
        app(CabutSesi::class)->jalankan($user);
        app(CatatAudit::class)->jalankan('akun.ubah_sandi', $user, null, null, $user->id);

        $this->pertahankanSesiIni($user);
    }

    private function pertahankanSesiIni(User $user): void
    {
        if (! app()->bound('session.store')) {
            return;
        }

        $sesi = app('session.store');
        $sesi->migrate(true);
        $sesi->put('versi_sesi', $user->versi_sesi);
        $sesi->put('password_hash_'.Auth::getDefaultDriver(), Auth::guard()->hashPasswordForCookie($user->getAuthPassword()));
    }
}
