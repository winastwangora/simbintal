@props(['judul', 'sub' => null, 'ikon' => null, 'jejak' => []])
{{-- Kepala halaman: remah roti, ikon, judul (h1), keterangan, dan slot tindakan. --}}
<header {{ $attributes->class(['kepala-halaman']) }}>
    @if ($jejak)
        <nav aria-label="Remah roti" class="mb-3">
            <ol class="flex flex-wrap items-center gap-1 text-sm text-muted">
                <li><a href="{{ route('app.beranda') }}" class="inline-flex min-h-11 items-center gap-1 rounded hover:text-brand-800 hover:underline"><x-heroicon-m-home class="size-4" aria-hidden="true" />Beranda</a></li>
                @foreach ($jejak as [$teks, $url])
                    <li class="flex items-center gap-1"><x-heroicon-m-chevron-right class="size-4 text-brand-300" aria-hidden="true" />
                        @if ($url)<a href="{{ $url }}" class="inline-flex min-h-11 items-center rounded hover:text-brand-800 hover:underline">{{ $teks }}</a>
                        @else<span aria-current="page" class="font-medium text-ink">{{ $teks }}</span>@endif
                    </li>
                @endforeach
            </ol>
        </nav>
    @endif
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex min-w-0 items-start gap-4">
            @if ($ikon)<span class="ikon-kepala" aria-hidden="true">@svg('heroicon-o-'.$ikon, 'size-7')</span>@endif
            <div class="min-w-0">
                <h1 class="judul-halaman">{{ $judul }}</h1>
                @if ($sub)<p class="mt-1 text-muted">{{ $sub }}</p>@endif
                {{ $info ?? '' }}
            </div>
        </div>
        @isset($aksi)<div class="flex flex-wrap gap-2">{{ $aksi }}</div>@endisset
    </div>
</header>
