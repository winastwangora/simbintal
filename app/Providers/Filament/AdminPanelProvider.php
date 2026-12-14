<?php

namespace App\Providers\Filament;

use App\Filament\Pages\UbahSandi;
use App\Filament\Support\AvatarInisial;
use App\Filament\Widgets\RingkasanSimbintal;
use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\SecurityHeaders;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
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
            // Tema khusus (resources/css/filament/admin/theme.css); mode gelap dimatikan agar kontras yang diuji berlaku.
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Konten website'),
                NavigationGroup::make('Master data'),
                NavigationGroup::make('Pengaturan'),
                NavigationGroup::make('Akun'),
            ])
            ->navigationItems([
                NavigationItem::make('Aplikasi SIMBINTAL')
                    ->url(fn () => route('app.beranda'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->sort(-10),
            ])
            ->userMenuItems([
                Action::make('ubah_sandi')
                    ->label('Ubah kata sandi')
                    ->icon(Heroicon::OutlinedKey)
                    ->url(fn () => UbahSandi::getUrl()),
            ])
            ->defaultAvatarProvider(AvatarInisial::class)
            // Font di-host sendiri (bawaan Filament memuat dari CDN pihak ketiga).
            ->font('Poppins', url: fn () => Vite::asset('resources/css/fonts.css'), provider: LocalFontProvider::class)
            // Warna mengikuti web resmi Pemkab Tangerang (magenta #a72583); shade 600 (tombol) dijaga kontrasnya >= 4.5:1 dengan putih.
            ->colors([
                'primary' => self::paletMagenta(),
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::hex('#d93737'),
                'info' => Color::hex('#0c226f'),
                'gray' => Color::Stone,
            ])
            // Pita gradasi magenta ke biru tua di atas panel.
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString('<link rel="apple-touch-icon" href="'.e(asset('apple-touch-icon.png')).'">'))
            ->renderHook(PanelsRenderHook::BODY_START, fn () => new HtmlString('<div aria-hidden="true" style="height:4px;background:linear-gradient(90deg,#8a1e6a,#a72583 40%,#f08cd0 75%,#0c226f)"></div>'))
            ->discoverResources(in: app_path('Modules/Konten/Filament/Resources'), for: 'App\\Modules\\Konten\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Wilayah/Filament/Resources'), for: 'App\\Modules\\Wilayah\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Akun/Filament/Resources'), for: 'App\\Modules\\Akun\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Audit/Filament/Resources'), for: 'App\\Modules\\Audit\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Usulan/Filament/Resources'), for: 'App\\Modules\\Usulan\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                RingkasanSimbintal::class,
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                PastikanAkunAktif::class,
                SecurityHeaders::class,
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
     * Skala magenta web resmi Pemkab Tangerang (#a72583 = 500); 500 dan 600 cukup gelap agar Filament memilih teks
     * terang di tombol (Filament mensyaratkan >= 4.5:1 untuk latar dan hover).
     *
     * @return array<int, string>
     */
    public static function paletMagenta(): array
    {
        $hex = [
            50 => '#faf4fb', 100 => '#f3e5f5', 200 => '#e6c6ea', 300 => '#d498d6', 400 => '#c23a9e',
            500 => '#a72583', 600 => '#8a1e6a', 700 => '#6e1855', 800 => '#4f113d', 900 => '#3c0d2f', 950 => '#320a27',
        ];

        return array_map(fn (string $h) => Color::convertToOklch($h), $hex);
    }
}
