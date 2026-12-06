<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#a72583">
    <title>@yield('title', 'SIMBINTAL')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <script>document.documentElement.classList.remove('no-js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-cream">
    <a href="#konten" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-brand-900 shadow-lg focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Lewati ke konten utama</a>
    <header class="header-app shadow-md">
        <div class="container-page flex min-h-16 flex-wrap items-center justify-between gap-x-4 gap-y-2 py-2">
            <a href="{{ route('app.beranda') }}" class="flex min-h-11 items-center gap-3 rounded-lg">
                <span class="rounded-xl bg-white p-1">@include('public.partials.logo', ['kelas' => 'h-9', 'alt' => ''])</span>
                <span class="leading-tight"><span class="block font-display text-lg font-bold text-white">SIMBINTAL</span><span class="block text-xs text-brand-100">Bagian Kesra Kab. Tangerang</span></span>
            </a>
            <div class="flex items-center gap-3">
                @php($belumBaca = auth()->user()?->unreadNotifications()->count() ?? 0)
                <a href="{{ route('app.notifikasi') }}" class="relative inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-white hover:bg-white/15" aria-label="Pemberitahuan, {{ $belumBaca }} belum dibaca">
                    <x-heroicon-o-bell class="size-6" aria-hidden="true" />
                    @if ($belumBaca > 0)<span class="absolute top-1 right-1 min-w-5 rounded-full bg-aksen-300 px-1 text-center text-xs font-bold text-brand-950" aria-hidden="true">{{ $belumBaca > 99 ? '99+' : $belumBaca }}</span>@endif
                </a>
                <span class="hidden text-sm font-medium text-brand-50 sm:inline">{{ auth()->user()?->name }}</span>
                <form method="post" action="{{ route('keluar') }}">
                    @csrf
                    <button class="inline-flex min-h-11 items-center gap-2 rounded-xl border-2 border-white/80 px-4 py-2 text-[0.95rem] font-semibold text-white transition-colors hover:bg-white hover:text-brand-800"><x-heroicon-o-arrow-left-start-on-rectangle class="size-5" aria-hidden="true" />Keluar</button>
                </form>
            </div>
        </div>
    </header>
    <main id="konten" tabindex="-1" class="container-page flex-1 py-8 focus:outline-none md:py-12">
        @yield('content')
    </main>
    <footer class="mt-8 border-t border-brand-100 bg-white py-6 text-center text-sm text-muted"><div class="container-page">&copy; {{ date('Y') }} Bagian Kesejahteraan Rakyat, Setda Kabupaten Tangerang &middot; SIMBINTAL</div></footer>
</body>
</html>
