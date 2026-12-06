{{--
    Kerangka halaman autentikasi: panel merek (layar lebar) + kartu formulir.
    Props: judul, sub, ikon (heroicon outline), langkah (teks kecil di atas judul), sisiJudul, sisi (array [ikon, teks]).
    Slot: default (formulir), kaki (tautan di bawah kartu).
--}}
@props([
    'judul',
    'sub' => null,
    'ikon' => 'lock-closed',
    'langkah' => null,
    'sisiJudul' => 'Layanan insentif keagamaan Kabupaten Tangerang',
    'sisi' => [
        ['shield-check', 'Data pribadi dienkripsi dan hanya dipakai untuk verifikasi.'],
        ['clipboard-document-check', 'Pantau usulan dari desa hingga keputusan bupati.'],
        ['bell-alert', 'Setiap perubahan status dikabarkan lewat pemberitahuan.'],
    ],
])

<div class="pola-geometris bg-cream py-10 md:py-16">
    <div class="container-page max-w-5xl">
        <div class="overflow-hidden rounded-3xl border border-brand-100 bg-white shadow-xl shadow-brand-900/10 lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            <div class="relative hidden flex-col justify-between gap-10 bg-gradient-to-br from-brand-700 via-brand-800 to-brand-950 p-10 text-white lg:flex">
                <div class="pola-geometris-terang pointer-events-none absolute inset-0" aria-hidden="true"></div>
                <div class="relative flex items-center gap-3">
                    <span class="shrink-0 rounded-xl bg-white px-2.5 py-2 shadow-sm">@include('public.partials.logo-gemilang', ['kelas' => 'h-10', 'alt' => ''])</span>
                    <span class="leading-tight">
                        <span class="block font-display text-lg font-bold">SIMBINTAL</span>
                        <span class="block text-sm text-brand-100">Bagian Kesra Kab. Tangerang</span>
                    </span>
                </div>
                <div class="relative">
                    <p class="font-display text-2xl leading-snug font-semibold">{{ $sisiJudul }}</p>
                    <ul class="mt-6 space-y-4" role="list">
                        @foreach ($sisi as [$ikonSisi, $teks])
                            <li class="flex items-start gap-3 text-[0.95rem] text-brand-50">
                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/20">@svg('heroicon-o-'.$ikonSisi, 'size-5 text-aksen-400', ['aria-hidden' => 'true'])</span>
                                <span class="pt-1.5">{{ $teks }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <p class="relative text-sm text-brand-100">Butuh bantuan? <a href="{{ route('layanan') }}" class="font-semibold text-white underline underline-offset-2">Baca syarat dan panduan</a></p>
            </div>

            <div class="p-6 sm:p-10">
                <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-600 to-brand-800 text-white shadow-md shadow-brand-900/20" aria-hidden="true">@svg('heroicon-o-'.$ikon, 'size-6')</span>
                @if ($langkah)<p class="mt-5 text-sm font-semibold tracking-wide text-brand-700 uppercase">{{ $langkah }}</p>@endif
                <h1 class="judul-bagian {{ $langkah ? 'mt-1' : 'mt-5' }} text-2xl sm:text-3xl">{{ $judul }}</h1>
                @if ($sub)<p class="mt-2 text-muted">{{ $sub }}</p>@endif

                <div class="mt-6">{{ $slot }}</div>

                @isset($kaki)
                    <div class="mt-8 border-t border-brand-100 pt-5 text-center text-[0.95rem] text-muted">{{ $kaki }}</div>
                @endisset
            </div>
        </div>
    </div>
</div>
