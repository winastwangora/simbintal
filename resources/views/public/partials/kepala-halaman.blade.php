{{-- Kepala halaman dalam: remah roti + judul + deskripsi opsional. --}}
<section class="pola-geometris border-b border-brand-100 bg-cream">
    <div class="container-page py-10 md:py-14">
        <nav aria-label="Remah roti">
            <ol class="flex flex-wrap items-center gap-1 text-sm text-muted">
                <li><a href="{{ route('beranda') }}" class="inline-flex min-h-11 items-center hover:text-brand-800 hover:underline">Beranda</a></li>
                @foreach ($jejak ?? [] as [$label, $url])
                    <li class="flex items-center gap-1">
                        <x-heroicon-m-chevron-right class="size-4" aria-hidden="true" />
                        @if ($url)
                            <a href="{{ $url }}" class="inline-flex min-h-11 items-center hover:text-brand-800 hover:underline">{{ $label }}</a>
                        @else
                            <span aria-current="page" class="inline-flex min-h-11 items-center font-medium text-brand-800">{{ $label }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
        <h1 class="judul-bagian mt-2">{{ $judul }}</h1>
        @if (! empty($keterangan))
            <p class="teks-lead mt-3 max-w-2xl">{{ $keterangan }}</p>
        @endif
    </div>
</section>
