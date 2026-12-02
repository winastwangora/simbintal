@php
    $menu = [
        ['Beranda', route('beranda'), 'beranda'],
        ['Profil', route('profil'), 'profil'],
        ['Program', route('program'), 'program'],
        ['Layanan', route('layanan'), 'layanan'],
        ['Berita', route('berita'), 'berita'],
        ['Agenda', route('agenda'), 'agenda'],
        ['Galeri', route('galeri'), 'galeri'],
        ['Unduhan', route('unduhan'), 'unduhan'],
    ];
@endphp
<header class="border-b border-gray-200 bg-white">
    <div class="container-page flex items-center justify-between gap-4 py-3">
        <a href="{{ route('beranda') }}" class="flex flex-col leading-tight">
            <span class="text-base font-bold text-brand-900">{{ config('simbintal.instansi.nama') }}</span>
            <span class="text-xs text-muted">{{ config('simbintal.instansi.induk') }}</span>
        </a>
        <div class="hidden gap-2 md:flex">
            @include('public.partials.tombol-simbintal')
        </div>
    </div>
    <nav aria-label="Navigasi utama" class="border-t border-gray-100 bg-brand-900">
        <ul class="container-page flex gap-1 overflow-x-auto py-1 text-sm text-white">
            @foreach ($menu as [$label, $url, $nama])
                <li>
                    <a href="{{ $url }}" @if (request()->routeIs($nama)) aria-current="page" @endif
                       class="block whitespace-nowrap rounded px-3 py-2.5 hover:bg-brand-700 {{ request()->routeIs($nama) ? 'bg-brand-700 font-semibold' : '' }}">{{ $label }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
    <div class="container-page flex gap-2 py-2 md:hidden">
        @include('public.partials.tombol-simbintal')
    </div>
</header>
