<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Akun\Console\BersihkanKtpSementara;
use App\Modules\Akun\Console\BersihkanOtp;
use App\Modules\Akun\Console\BuatAdmin;
use App\Modules\Akun\Console\PengingatVerifikasiAkunCommand;
use App\Modules\Akun\Console\TinjauanAksesCommand;
use App\Modules\Akun\Contracts\OtpChannel;
use App\Modules\Akun\Listeners\CatatLoginTerakhir;
use App\Modules\Akun\Listeners\CatatVersiSesi;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Otp\OtpSurel;
use App\Modules\Akun\Policies\PemohonPolicy;
use App\Modules\Akun\Policies\UserPolicy;
use App\Modules\Audit\Console\PeriksaKeamanan;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Audit\Policies\AuditLogPolicy;
use App\Modules\Cadangan\Console\CadanganBersihkan;
use App\Modules\Cadangan\Console\CadanganBuat;
use App\Modules\Cadangan\Console\CadanganPulihkan;
use App\Modules\Cadangan\Console\CadanganUji;
use App\Modules\Konten\Console\TerbitkanTerjadwal;
use App\Modules\Konten\Events\KontenDiterbitkan;
use App\Modules\Konten\Events\KontenDiturunkan;
use App\Modules\Konten\Events\KontenDiubah;
use App\Modules\Konten\Events\MediaDiubah;
use App\Modules\Konten\Events\MenuDiubah;
use App\Modules\Konten\Listeners\BersihkanCacheHalaman;
use App\Modules\Konten\Models\Konten;
use App\Modules\Konten\Models\Media;
use App\Modules\Konten\Models\Menu;
use App\Modules\Konten\Policies\KontenPolicy;
use App\Modules\Konten\Policies\MediaPolicy;
use App\Modules\Konten\Policies\MenuPolicy;
use App\Modules\Nominatif\Console\BuatTokenApi;
use App\Modules\Notifikasi\Console\BersihkanNotifikasi;
use App\Modules\Notifikasi\Listeners\PemberitahuanPetugas;
use App\Modules\Usulan\Events\StatusUsulanBerubah;
use App\Modules\Usulan\Listeners\CatatStatusUsulan;
use App\Modules\Usulan\Models\ImporPenerima;
use App\Modules\Wilayah\Console\ImporWilayahCommand;
use App\Modules\Wilayah\Console\UmumkanPeriodeDibuka;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\ImporWilayah;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\ParameterAturan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use App\Modules\Wilayah\Policies\MasterDataPolicy;
use App\Modules\Wilayah\Policies\ParameterAturanPolicy;
use Dedoc\Scramble\Scramble;
use Illuminate\Auth\Events\Login;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public const MODULES = [
        'Wilayah', 'Akun', 'Konten', 'Usulan', 'Validasi', 'Verifikasi',
        'Nominatif', 'Sk', 'Notifikasi', 'Audit', 'Laporan',
    ];

    public function register(): void
    {
        // O-12: kanal OTP dapat diganti lewat OTP_KANAL; saat ini hanya surel.
        $this->app->bind(OtpChannel::class, OtpSurel::class);
    }

    public function boot(): void
    {
        Event::listen(
            [KontenDiterbitkan::class, KontenDiturunkan::class, KontenDiubah::class, MenuDiubah::class, MediaDiubah::class],
            BersihkanCacheHalaman::class,
        );

        Event::listen(Login::class, CatatLoginTerakhir::class);
        Event::listen(Login::class, CatatVersiSesi::class);
        Event::listen(StatusUsulanBerubah::class, CatatStatusUsulan::class);
        Event::listen(StatusUsulanBerubah::class, PemberitahuanPetugas::class);
        // US-12.5: dokumentasi API di /api/docs hanya untuk Admin Kesra yang masuk.
        Gate::define('viewApiDocs', fn (?User $user) => $user?->hasRole('admin_kesra') === true);
        Scramble::configure()->routes(fn (Route $route) => str_starts_with($route->uri(), 'api/v1'));
        Scramble::registerUiRoute('api/docs');
        Scramble::registerJsonSpecificationRoute('api/docs.json');
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        Gate::policy(Konten::class, KontenPolicy::class);
        Gate::policy(Menu::class, MenuPolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Pemohon::class, PemohonPolicy::class);
        Gate::policy(ParameterAturan::class, ParameterAturanPolicy::class);
        foreach ([Kecamatan::class, DesaKelurahan::class, TahunAnggaran::class, Kuota::class, NominalInsentif::class, Jadwal::class, ImporWilayah::class, ImporPenerima::class] as $master) {
            Gate::policy($master, MasterDataPolicy::class);
        }

        $this->commands([TerbitkanTerjadwal::class, BuatAdmin::class, BersihkanOtp::class, BersihkanKtpSementara::class, PengingatVerifikasiAkunCommand::class, ImporWilayahCommand::class, BuatTokenApi::class, CadanganBuat::class, CadanganBersihkan::class, CadanganUji::class, CadanganPulihkan::class, PeriksaKeamanan::class, BersihkanNotifikasi::class, UmumkanPeriodeDibuka::class, TinjauanAksesCommand::class]);

        foreach (self::MODULES as $module) {
            $migrations = app_path("Modules/{$module}/Database/migrations");

            if (File::isDirectory($migrations)) {
                $this->loadMigrationsFrom($migrations);
            }
        }
    }
}
