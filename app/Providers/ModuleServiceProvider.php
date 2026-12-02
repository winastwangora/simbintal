<?php

namespace App\Providers;

use App\Modules\Konten\Console\TerbitkanTerjadwal;
use App\Modules\Konten\Models\Konten;
use App\Modules\Konten\Policies\KontenPolicy;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public const MODULES = [
        'Wilayah', 'Akun', 'Konten', 'Usulan', 'Validasi', 'Verifikasi',
        'Nominatif', 'Sk', 'Notifikasi', 'Audit', 'Laporan',
    ];

    public function boot(): void
    {
        Gate::policy(Konten::class, KontenPolicy::class);

        $this->commands([TerbitkanTerjadwal::class]);

        foreach (self::MODULES as $module) {
            $migrations = app_path("Modules/{$module}/Database/migrations");

            if (File::isDirectory($migrations)) {
                $this->loadMigrationsFrom($migrations);
            }
        }
    }
}
