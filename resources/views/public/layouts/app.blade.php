<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d3d25">
    <title>@yield('title', 'Bagian Kesra Kabupaten Tangerang')</title>
    <meta name="description" content="@yield('description', 'Informasi, program, dan layanan SIMBINTAL Bagian Kesejahteraan Rakyat Sekretariat Daerah Kabupaten Tangerang.')">
    <meta property="og:title" content="@yield('title', 'Bagian Kesra Kabupaten Tangerang')">
    <meta property="og:description" content="@yield('description', 'Informasi, program, dan layanan SIMBINTAL Bagian Kesejahteraan Rakyat Sekretariat Daerah Kabupaten Tangerang.')">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%2314663c'/%3E%3Cpath d='M16 5l3.2 7.8L27 16l-7.8 3.2L16 27l-3.2-7.8L5 16l7.8-3.2z' fill='%23e5b53d'/%3E%3C/svg%3E">
    {{-- Dijalankan sebelum render agar menu ponsel tidak berkedip; tanpa JavaScript kelas no-js tetap ada dan menu tampil. --}}
    <script>document.documentElement.classList.remove('no-js')</script>
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-brand-900 shadow-lg focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Lewati ke konten utama</a>
    @include('public.partials.header')
    <main id="konten" tabindex="-1" class="flex-1 focus:outline-none">
        @yield('content')
    </main>
    @include('public.partials.footer')
</body>
</html>
