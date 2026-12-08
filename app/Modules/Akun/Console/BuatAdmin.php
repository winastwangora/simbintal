<?php

namespace App\Modules\Akun\Console;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use Database\Seeders\PermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

/**
 * Membuat akun Admin Kesra pertama. Kata sandi tidak pernah disimpan di repositori:
 * dibuat acak dan ditampilkan sekali, atau diketik lewat prompt tersembunyi.
 */
class BuatAdmin extends Command
{
    protected $signature = 'akun:buat-admin {email : Surel admin} {--nama=Admin Kesra : Nama lengkap} {--acak : Buat kata sandi acak dan tampilkan sekali}';

    protected $description = 'Buat akun Admin Kesra (role admin_kesra) dan seed role/permission bila belum ada';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $nama = (string) $this->option('nama');

        if (Validator::make(['email' => $email], ['email' => 'required|email:rfc'])->fails()) {
            $this->error('Surel tidak valid.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Akun dengan surel ini sudah ada. Perintah ini tidak mengubah akun yang ada.');

            return self::FAILURE;
        }

        if (! Role::where('name', 'admin_kesra')->exists()) {
            $this->call('db:seed', ['--class' => PermissionSeeder::class, '--force' => true]);
        }

        $tampilkan = false;

        if ($this->option('acak') || ! $this->input->isInteractive()) {
            $sandi = Str::password(16, symbols: false);
            $tampilkan = true;
        } else {
            $sandi = (string) $this->secret('Kata sandi (min. 10 karakter, huruf besar, kecil, angka)');

            if (Validator::make(['p' => $sandi], ['p' => Password::min(10)->mixedCase()->numbers()])->fails()) {
                $this->error('Kata sandi tidak memenuhi syarat.');

                return self::FAILURE;
            }
        }

        $user = User::create(['name' => $nama, 'email' => $email, 'password' => $sandi]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole('admin_kesra');
        $user->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);

        $this->info("Akun admin dibuat: {$email}");

        if ($tampilkan) {
            $this->warn("Kata sandi (hanya tampil sekali, simpan di tempat aman): {$sandi}");
        }

        return self::SUCCESS;
    }
}
