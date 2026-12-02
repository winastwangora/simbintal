@php
    $menu = \App\Modules\Konten\Support\MenuPublik::pohon();
    $aktif = fn (string $url) => ($path = trim(parse_url($url, PHP_URL_PATH) ?? '/', '/')) === ''
        ? request()->is('/')
        : request()->is($path, $path.'/*');
@endphp
<header class="sticky top-0 z-40 border-b border-brand-100/80 bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/85">
    <div class="pita-logo" aria-hidden="true"></div>
    <div class="container-page flex h-16 items-center justify-between gap-3 lg:h-20">
        <a href="{{ route('beranda') }}" class="flex min-h-11 min-w-0 items-center gap-3 rounded-lg xl:shrink-0">
            @include('public.partials.logo', ['kelas' => 'h-11 lg:h-12', 'alt' => ''])
            <span class="flex min-w-0 flex-col leading-tight">
                <span class="font-display text-base font-bold text-brand-900 sm:hidden">Bagian Kesra</span>
                <span class="hidden font-display text-base font-bold whitespace-nowrap text-brand-900 sm:block">{{ config('simbintal.instansi.nama') }}</span>
                <span class="text-xs text-muted sm:hidden">Setda Kabupaten Tangerang</span>
                <span class="hidden truncate text-xs text-muted sm:block">{{ config('simbintal.instansi.induk') }}</span>
            </span>
        </a>

        {{-- Navigasi desktop --}}
        <nav aria-label="Navigasi utama" class="hidden xl:block">
            <ul class="flex items-center gap-0.5 text-[0.95rem] font-medium">
                @foreach ($menu as $item)
                    <li class="group relative">
                        <a href="{{ $item['url'] }}" @if ($aktif($item['url'])) aria-current="page" @endif
                           class="inline-flex min-h-11 items-center gap-1 rounded-lg px-2.5 whitespace-nowrap text-ink transition-colors hover:bg-brand-50 hover:text-brand-800 aria-[current=page]:bg-brand-50 aria-[current=page]:font-semibold aria-[current=page]:text-brand-800">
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

        <div class="flex items-center gap-1 sm:gap-2">
            <a href="{{ route('cari') }}" class="inline-flex size-11 items-center justify-center rounded-xl text-brand-800 hover:bg-brand-50" aria-label="Cari di situs">
                <x-heroicon-o-magnifying-glass class="size-6" aria-hidden="true" />
            </a>
            <div class="hidden items-center gap-2 2xl:flex">
                @include('public.partials.tombol-simbintal', ['ringkas' => true])
            </div>
            <button type="button" data-menu-tombol aria-controls="menu-ponsel" aria-expanded="false"
                    class="group inline-flex size-11 items-center justify-center rounded-xl text-brand-800 hover:bg-brand-50 xl:hidden">
                <span class="sr-only">Menu</span>
                <x-heroicon-o-bars-3 class="size-7 group-aria-expanded:hidden" aria-hidden="true" />
                <x-heroicon-o-x-mark class="hidden size-7 group-aria-expanded:block" aria-hidden="true" />
            </button>
        </div>
    </div>

    {{-- Navigasi ponsel/tablet --}}
    <div id="menu-ponsel" hidden class="max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-brand-100 bg-white xl:hidden">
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
