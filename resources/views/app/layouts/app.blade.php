<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#a72583">
    <title>@yield('title', 'SIMBINTAL')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>{!! \App\Http\Middleware\SecurityHeaders::SKRIP_NO_JS !!}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $pengguna = auth()->user();
    $belumBaca = $pengguna?->unreadNotifications()->count() ?? 0;
    $namaPeran = [
        'pemohon' => 'Pemohon', 'operator_desa' => 'Operator Desa/Kelurahan', 'kasi_kecamatan' => 'Kasi PMD Kecamatan', 'camat' => 'Camat',
        'mui_kecamatan' => 'MUI Kecamatan', 'admin_kesra' => 'Admin Kesra', 'mui_kabupaten' => 'MUI Kabupaten', 'pimpinan' => 'Pimpinan',
    ][(string) $pengguna?->getRoleNames()->first()] ?? 'Pengguna';
    $inisial = collect(preg_split('/\s+/', trim((string) $pengguna?->name)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
@endphp
<body class="min-h-screen bg-cream">
    <a href="#konten" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-brand-900 shadow-lg focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Lewati ke konten utama</a>
    <div class="flex min-h-screen">
        {{-- Bilah samping (desktop) --}}
        <aside class="sidebar-app" aria-label="Navigasi utama">
            <a href="{{ route('app.beranda') }}" class="mx-4 mt-5 mb-4 flex items-center gap-3 rounded-2xl bg-white px-3 py-2.5 shadow-lg shadow-black/20 ring-1 ring-white/40 transition-shadow hover:shadow-xl">
                @include('public.partials.logo-gemilang', ['kelas' => 'h-11', 'alt' => ''])
                <span class="min-w-0 border-l border-brand-100 pl-3 leading-tight"><span class="block font-display text-lg font-bold tracking-wide text-brand-900">SIMBINTAL</span><span class="block text-xs text-muted">Bagian Kesra</span></span>
            </a>
            <div class="mx-6 mb-2 h-px bg-white/10" aria-hidden="true"></div>
            @if ($pengguna)@include('app.layouts.navigasi')@endif
            <div class="mt-auto border-t border-white/10 p-4 text-xs text-brand-200">Bantuan: hubungi Bagian Kesra Setda Kabupaten Tangerang.</div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="topbar-app">
                <div class="flex min-h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-2">
                        <button type="button" data-menu-tombol aria-expanded="false" aria-controls="menu-ponsel" class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-xl border border-brand-200 px-3 font-semibold text-brand-900 hover:bg-brand-50 xl:hidden">
                            <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" /><span>Menu</span>
                        </button>
                        <a href="{{ route('app.beranda') }}" class="flex items-center gap-2 rounded-lg xl:hidden">
                            @include('public.partials.logo-gemilang', ['kelas' => 'h-8 sm:h-9', 'alt' => ''])
                            <span class="sr-only font-display text-lg font-bold text-brand-900 sm:not-sr-only">SIMBINTAL<span class="sr-only">, beranda</span></span>
                        </a>
                    </div>
                    <div class="flex items-center gap-2 sm:gap-3">
                        <a href="{{ route('app.notifikasi') }}" class="relative inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl text-brand-900 hover:bg-brand-50" aria-label="Pemberitahuan, {{ $belumBaca }} belum dibaca">
                            <x-heroicon-o-bell class="size-6" aria-hidden="true" />
                            @if ($belumBaca > 0)<span class="absolute top-1 right-1 min-w-5 rounded-full bg-brand-700 px-1 text-center text-xs font-bold text-white ring-2 ring-white" aria-hidden="true">{{ $belumBaca > 99 ? '99+' : $belumBaca }}</span>@endif
                        </a>
                        <div class="flex items-center gap-3 border-l border-brand-100 pl-3">
                            <span class="avatar-inisial" aria-hidden="true">{{ $inisial ?: '?' }}</span>
                            <span class="hidden leading-tight md:block"><span class="block text-sm font-semibold text-ink">{{ $pengguna?->name }}</span><span class="block text-xs text-muted">{{ $namaPeran }}</span></span>
                        </div>
                        <form method="post" action="{{ route('keluar') }}">
                            @csrf
                            <button class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-[0.95rem] font-semibold text-brand-800 hover:bg-brand-50"><x-heroicon-o-arrow-right-start-on-rectangle class="size-5" aria-hidden="true" /><span class="hidden sm:inline">Keluar</span><span class="sr-only sm:hidden">Keluar</span></button>
                        </form>
                    </div>
                </div>
                {{-- Menu ponsel/tablet --}}
                <div id="menu-ponsel" class="menu-ponsel-app max-h-[75vh] overflow-y-auto border-t border-brand-100 bg-white shadow-lg xl:hidden" hidden>
                    <p class="px-6 pt-4 text-sm text-muted">Masuk sebagai <strong class="text-ink">{{ $namaPeran }}</strong></p>
                    @if ($pengguna)@include('app.layouts.navigasi')@endif
                </div>
            </header>

            <main id="konten" tabindex="-1" class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 focus:outline-none sm:px-6 md:py-10 lg:px-8">
                @yield('content')
            </main>
            <footer class="border-t border-brand-100 bg-white px-4 py-5 text-center text-sm text-muted sm:px-6 lg:px-8">
                &copy; {{ date('Y') }} Bagian Kesejahteraan Rakyat, Setda Kabupaten Tangerang &middot; SIMBINTAL
            </footer>
        </div>
    </div>
</body>
</html>
