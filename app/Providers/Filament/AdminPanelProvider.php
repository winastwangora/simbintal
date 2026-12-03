<?php

namespace App\Providers\Filament;

use App\Filament\Support\AvatarInisial;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // AUTH-03: Admin Kesra wajib 2FA TOTP; tanpa itu hanya halaman aktivasi yang terbuka.
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable()->brandName('SIMBINTAL'),
            ], isRequired: true)
            ->brandName('SIMBINTAL - Kesra')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.png'))
            ->defaultAvatarProvider(AvatarInisial::class)
            // Font di-host sendiri (bawaan Filament memuat dari CDN pihak ketiga).
            ->font('Inter Variable', url: fn () => Vite::asset('resources/css/fonts.css'), provider: LocalFontProvider::class)
            // Warna dari lambang Kabupaten Tangerang; shade 600 (tombol) dijaga kontrasnya >= 4.5:1 dengan putih.
            ->colors([
                'primary' => self::paletHijau(),
                'success' => self::paletHijau(),
                'warning' => Color::hex('#ac7732'),
                'danger' => Color::hex('#e62129'),
                'info' => Color::hex('#006db8'),
                'gray' => Color::Stone,
            ])
            // Pita empat warna lambang di atas panel.
            ->renderHook(PanelsRenderHook::BODY_START, fn () => new HtmlString('<div aria-hidden="true" style="height:4px;background:linear-gradient(90deg,#e62129 0 25%,#2cad42 25% 50%,#fff100 50% 75%,#006db8 75% 100%)"></div>'))
            ->discoverResources(in: app_path('Modules/Konten/Filament/Resources'), for: 'App\\Modules\\Konten\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Wilayah/Filament/Resources'), for: 'App\\Modules\\Wilayah\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Akun/Filament/Resources'), for: 'App\\Modules\\Akun\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Audit/Filament/Resources'), for: 'App\\Modules\\Audit\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * Skala hijau lambang. Hijau lambang (#2cad42) = 400; 500 dan 600 cukup gelap agar Filament memilih teks
     * terang di tombol (Filament mensyaratkan >= 4.5:1 untuk latar dan hover).
     *
     * @return array<int, string>
     */
    public static function paletHijau(): array
    {
        $hex = [
            50 => '#effbf1', 100 => '#d6f5dc', 200 => '#aeeab8', 300 => '#75dc86', 400 => '#2cad42',
            500 => '#1f7d30', 600 => '#1c6e2a', 700 => '#165521', 800 => '#103f18', 900 => '#0c3212', 950 => '#09250e',
        ];

        return array_map(fn (string $h) => Color::convertToOklch($h), $hex);
    }
}
