@php
    $menu = \App\Modules\Konten\Support\MenuPublik::pohon();
    $aktif = fn (string $url) => ($path = trim(parse_url($url, PHP_URL_PATH) ?? '/', '/')) === ''
        ? request()->is('/')
        : request()->is($path, $path.'/*');
@endphp
<header class="border-b border-gray-200 bg-white">
    <div class="container-page flex items-center justify-between gap-4 py-3">
        <a href="{{ route('beranda') }}" class="flex flex-col leading-tight">
            <span class="text-base font-bold text-brand-900">{{ config('simbintal.instansi.nama') }}</span>
            <span class="text-xs text-muted">{{ config('simbintal.instansi.induk') }}</span>
        </a>
        <form method="get" action="{{ route('cari') }}" role="search" class="hidden md:block">
            <label for="cari-header" class="sr-only">Cari</label>
            <input id="cari-header" name="q" minlength="3" placeholder="Cari..." class="min-h-11 rounded-lg border border-gray-300 px-3 text-sm">
        </form>
        <div class="hidden gap-2 md:flex">
            @include('public.partials.tombol-simbintal')
        </div>
    </div>
    <nav aria-label="Navigasi utama" class="border-t border-gray-100 bg-brand-900">
        <ul class="container-page flex flex-wrap gap-x-1 py-1 text-sm text-white">
            @foreach ($menu as $item)
                <li class="group relative">
                    <a href="{{ $item['url'] }}" @if ($aktif($item['url'])) aria-current="page" @endif
                       class="block whitespace-nowrap rounded px-3 py-2.5 hover:bg-brand-700 {{ $aktif($item['url']) ? 'bg-brand-700 font-semibold' : '' }}">{{ $item['label'] }}</a>
                    @if ($item['anak'])
                        <ul class="invisible absolute left-0 z-20 min-w-48 rounded-b bg-brand-900 py-1 shadow-lg group-focus-within:visible group-hover:visible">
                            @foreach ($item['anak'] as $anak)
                                <li><a href="{{ $anak['url'] }}" class="block whitespace-nowrap px-3 py-2.5 hover:bg-brand-700">{{ $anak['label'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
    <div class="container-page flex gap-2 py-2 md:hidden {{ request()->is('/') ? 'hidden' : '' }}">
        @include('public.partials.tombol-simbintal')
    </div>
</header>
