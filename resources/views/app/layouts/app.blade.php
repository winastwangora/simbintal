<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1c6e2a">
    <title>@yield('title', 'SIMBINTAL')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <script>document.documentElement.classList.remove('no-js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream">
    <a href="#konten" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-brand-900 shadow-lg focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Lewati ke konten utama</a>
    <div class="pita-logo" aria-hidden="true"></div>
    <header class="border-b border-brand-100 bg-white">
        <div class="container-page flex min-h-16 flex-wrap items-center justify-between gap-x-4 gap-y-2 py-2">
            <a href="{{ route('app.beranda') }}" class="flex min-h-11 items-center gap-3 rounded-lg">
                @include('public.partials.logo', ['kelas' => 'h-10', 'alt' => ''])
                <span class="leading-tight"><span class="block font-display font-bold text-brand-900">SIMBINTAL</span><span class="block text-xs text-muted">Bagian Kesra Kab. Tangerang</span></span>
            </a>
            <div class="flex items-center gap-3">
                @php($belumBaca = auth()->user()?->unreadNotifications()->count() ?? 0)
                <a href="{{ route('app.notifikasi') }}" class="relative inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-brand-900 hover:bg-brand-50" aria-label="Pemberitahuan, {{ $belumBaca }} belum dibaca">
                    <x-heroicon-o-bell class="size-6" aria-hidden="true" />
                    @if ($belumBaca > 0)<span class="absolute top-1 right-1 min-w-5 rounded-full bg-red-700 px-1 text-center text-xs font-bold text-white" aria-hidden="true">{{ $belumBaca > 99 ? '99+' : $belumBaca }}</span>@endif
                </a>
                <span class="hidden text-sm text-muted sm:inline">{{ auth()->user()?->name }}</span>
                <form method="post" action="{{ route('keluar') }}">
                    @csrf
                    <button class="btn-outline min-h-11 px-4 py-2 text-[0.95rem]"><x-heroicon-o-arrow-left-start-on-rectangle class="size-5" aria-hidden="true" />Keluar</button>
                </form>
            </div>
        </div>
    </header>
    <main id="konten" tabindex="-1" class="container-page py-8 focus:outline-none md:py-12">
        @yield('content')
    </main>
</body>
</html>
