<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Bagian Kesra Kabupaten Tangerang')</title>
    <meta name="description" content="@yield('description', 'Informasi, program, dan layanan SIMBINTAL Bagian Kesejahteraan Rakyat Sekretariat Daerah Kabupaten Tangerang.')">
    <meta property="og:title" content="@yield('title', 'Bagian Kesra Kabupaten Tangerang')">
    <meta property="og:description" content="@yield('description', 'Informasi, program, dan layanan SIMBINTAL Bagian Kesejahteraan Rakyat Sekretariat Daerah Kabupaten Tangerang.')">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">Lewati ke konten</a>
    @include('public.partials.header')
    <main id="konten" class="flex-1">
        @yield('content')
    </main>
    @include('public.partials.footer')
</body>
</html>
