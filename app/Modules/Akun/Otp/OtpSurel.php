<?php

namespace App\Modules\Akun\Otp;

use App\Models\User;
use App\Modules\Akun\Contracts\OtpChannel;
use App\Modules\Akun\Notifications\KodeOtp;

class OtpSurel implements OtpChannel
{
    public function nama(): string
    {
        return 'surel';
    }

    public function tujuan(User $user): ?string
    {
        return $user->email;
    }

    public function kirim(User $user, string $kode, int $berlakuMenit): void
    {
        $user->notify(new KodeOtp($kode, $berlakuMenit));
    }
}
