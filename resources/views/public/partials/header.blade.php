@php
    $menu = \App\Modules\Konten\Support\MenuPublik::pohon();
    $aktif = fn (string $url) => ($path = trim(parse_url($url, PHP_URL_PATH) ?? '/', '/')) === ''
        ? request()->is('/')
        : request()->is($path, $path.'/*');
@endphp
<header class="sticky top-0 z-40 border-b border-brand-100 bg-white shadow-[0_6px_20px_-12px_rgb(79_17_61/0.18)]">
    <div class="pita-logo" aria-hidden="true"></div>

    {{-- Baris identitas: nama instansi di kiri, logo daerah "Tangerang Gemilang" di kanan atas (latar putih). --}}
    <div class="container-page flex h-16 items-center justify-between gap-2 sm:gap-3 lg:h-[4.5rem]">
        <a href="{{ route('beranda') }}" class="group flex min-h-11 min-w-0 items-center gap-2.5 rounded-lg sm:gap-3">
            <span class="h-10 w-1.5 shrink-0 rounded-full bg-gradient-to-b from-brand-500 via-brand-700 to-aksen-500 lg:h-12" aria-hidden="true"></span>
            <span class="flex min-w-0 flex-col leading-tight">
                <span class="hidden text-[0.7rem] font-semibold tracking-[0.14em] text-brand-700 uppercase lg:block">Pemerintah Kabupaten Tangerang</span>
                <span class="font-display text-[0.95rem] font-bold whitespace-nowrap text-brand-900 group-hover:text-brand-700 min-[360px]:text-base sm:hidden">Bagian Kesra</span>
                <span class="hidden font-display text-lg font-bold whitespace-nowrap text-brand-900 group-hover:text-brand-700 sm:block">{{ config('simbintal.instansi.nama') }}</span>
                <span class="truncate text-xs text-muted sm:text-sm"><span class="sm:hidden">Setda Kab. Tangerang</span><span class="hidden sm:inline">{{ config('simbintal.instansi.induk') }}</span></span>
            </span>
        </a>

        <div class="flex shrink-0 items-center min-[360px]:gap-1 sm:gap-2">
            <div class="hidden items-center gap-2 lg:flex">
                @include('public.partials.tombol-simbintal', ['ringkas' => true])
            </div>
            <a href="{{ route('cari') }}" class="inline-flex size-11 items-center justify-center rounded-xl text-brand-800 hover:bg-brand-50 xl:hidden" aria-label="Cari di situs">
                <x-heroicon-o-magnifying-glass class="size-6" aria-hidden="true" />
            </a>
            <button type="button" data-menu-tombol aria-controls="menu-ponsel" aria-expanded="false"
                    class="group inline-flex size-11 items-center justify-center rounded-xl text-brand-800 hover:bg-brand-50 xl:hidden">
                <span class="sr-only">Menu</span>
                <x-heroicon-o-bars-3 class="size-7 group-aria-expanded:hidden" aria-hidden="true" />
                <x-heroicon-o-x-mark class="hidden size-7 group-aria-expanded:block" aria-hidden="true" />
            </button>
            <span class="mx-1 hidden h-10 w-px bg-brand-100 min-[400px]:block lg:mx-2" aria-hidden="true"></span>
            <img src="{{ asset('images/logo-tangerang-gemilang.png') }}" width="360" height="182"
                 alt="Kabupaten Tangerang Gemilang" class="ml-1 h-8 w-auto shrink-0 min-[360px]:h-9 lg:h-14" decoding="async">
        </div>
    </div>

    {{-- Baris navigasi desktop --}}
    <div class="hidden border-t border-brand-100 bg-white xl:block">
        <div class="container-page flex h-12 items-center justify-between gap-4">
            <nav aria-label="Navigasi utama">
                <ul class="flex items-center gap-0.5 text-[0.95rem] font-medium">
                    @foreach ($menu as $item)
                        <li class="group relative">
                            <a href="{{ $item['url'] }}" @if ($aktif($item['url'])) aria-current="page" @endif
                               class="relative inline-flex min-h-11 items-center gap-1 rounded-lg px-3 whitespace-nowrap text-ink transition-colors hover:bg-brand-50 hover:text-brand-800 aria-[current=page]:font-semibold aria-[current=page]:text-brand-800 aria-[current=page]:after:absolute aria-[current=page]:after:inset-x-3 aria-[current=page]:after:-bottom-px aria-[current=page]:after:h-0.5 aria-[current=page]:after:rounded-full aria-[current=page]:after:bg-brand-600">
                                {{ $item['label'] }}
                                @if ($item['anak'])
                                    <x-heroicon-m-chevron-down class="size-4 opacity-70" aria-hidden="true" />
                                @endif
                            </a>
                            @if ($item['anak'])
                                <ul class="invisible absolute left-0 top-full z-50 min-w-56 translate-y-1 rounded-xl border border-brand-100 bg-white p-2 opacity-0 shadow-xl transition-all group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100">
                                    @foreach ($item['anak'] as $anak)
                                        <li><a href="{{ $anak['url'] }}" class="flex min-h-11 items-center rounded-lg px-3 hover:bg-brand-50">{{ $anak['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
            <a href="{{ route('cari') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-[0.95rem] font-medium text-brand-800 hover:bg-brand-50">
                <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />Cari
            </a>
        </div>
    </div>

    {{-- Navigasi ponsel/tablet --}}
    <div id="menu-ponsel" hidden class="max-h-[calc(100dvh-5rem)] overflow-y-auto border-t border-brand-100 bg-white xl:hidden">
        <nav aria-label="Navigasi utama (ponsel)" class="container-page py-4">
            <ul class="space-y-1 text-lg">
                @foreach ($menu as $item)
                    <li>
                        <a href="{{ $item['url'] }}" @if ($aktif($item['url'])) aria-current="page" @endif
                           class="flex min-h-12 items-center rounded-xl px-3 font-medium hover:bg-brand-50 aria-[current=page]:bg-brand-50 aria-[current=page]:text-brand-800">{{ $item['label'] }}</a>
                        @if ($item['anak'])
                            <ul class="ml-4 space-y-1 border-l-2 border-brand-100 pl-3">
                                @foreach ($item['anak'] as $anak)
                                    <li><a href="{{ $anak['url'] }}" class="flex min-h-11 items-center rounded-lg px-3 text-base hover:bg-brand-50">{{ $anak['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 grid gap-2 border-t border-brand-100 pt-4 sm:grid-cols-2">
                @include('public.partials.tombol-simbintal')
            </div>
        </nav>
    </div>
</header>
