<?php

namespace App\Modules\Akun\Console;

use App\Modules\Akun\Models\Otp;
use Illuminate\Console\Command;

class BersihkanOtp extends Command
{
    protected $signature = 'otp:bersihkan';

    protected $description = 'Hapus OTP yang sudah kedaluwarsa';

    public function handle(): int
    {
        $this->info(Otp::where('kedaluwarsa_pada', '<', now())->delete().' OTP kedaluwarsa dihapus.');

        return self::SUCCESS;
    }
}
