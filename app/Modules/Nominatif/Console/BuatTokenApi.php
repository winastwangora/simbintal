<?php

namespace App\Modules\Nominatif\Console;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Audit\Actions\CatatAudit;
use Illuminate\Console\Command;

/** US-12.5: penerbitan token API v1 (ability nominatif:read) untuk Admin Kesra atau Pimpinan aktif; token tampil sekali. */
class BuatTokenApi extends Command
{
    protected $signature = 'api:buat-token {email} {nama : Nama token, misalnya sistem penerima}';

    protected $description = 'Terbitkan token API v1 (hanya-baca nominatif), berlaku 90 hari.';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null || $user->status !== StatusAkun::Aktif || ! $user->hasAnyRole(['admin_kesra', 'pimpinan'])) {
            $this->error('Akun tidak ditemukan, tidak aktif, atau bukan Admin Kesra/Pimpinan.');

            return self::FAILURE;
        }

        $token = $user->createToken((string) $this->argument('nama'), ['nominatif:read'], now()->addDays(90));
        app(CatatAudit::class)->jalankan('api.token_terbit', $user, null, ['nama' => $this->argument('nama')], $user->getKey());
        $this->line('Token (simpan sekarang, tidak akan ditampilkan lagi):');
        $this->line($token->plainTextToken);

        return self::SUCCESS;
    }
}
