@extends('public.layouts.app')

@section('title', 'Bagian Kesra Kabupaten Tangerang | SIMBINTAL')

@php
    $alur = [
        ['heroicon-o-user-plus', 'Buat akun', 'Daftar sendiri dengan NIK dan verifikasi nomor ponsel atau surel.'],
        ['heroicon-o-shield-check', 'Akun diverifikasi desa', 'Operator desa/kelurahan domisili memeriksa akun Anda.'],
        ['heroicon-o-document-arrow-up', 'Isi usulan', 'Lengkapi formulir dan unggah berkas langsung dari kamera ponsel.'],
        ['heroicon-o-building-office-2', 'Verifikasi berjenjang', 'Diperiksa desa, kecamatan, MUI kecamatan, Bagian Kesra, dan MUI kabupaten.'],
        ['heroicon-o-document-check', 'Penetapan SK', 'Penerima yang lolos ditetapkan dalam surat keputusan.'],
    ];

    $berkas = [
        ['heroicon-o-identification', 'KTP elektronik'],
        ['heroicon-o-user-circle', 'Pas foto 3x4'],
        ['heroicon-o-document-text', 'Surat keterangan Kepala Desa/Lurah'],
        ['heroicon-o-banknotes', 'Buku tabungan Bank BJB'],
        ['heroicon-o-receipt-percent', 'NPWP'],
    ];

    $tanya = [
        ['Siapa yang dapat mendaftar?', 'Guru Ngaji dan Petugas Pemulasaran Jenazah yang berdomisili di Kabupaten Tangerang. Setiap orang hanya dapat diusulkan pada satu program dalam satu tahun anggaran.'],
        ['Apakah bisa mendaftar lewat ponsel?', 'Bisa. Seluruh langkah, termasuk memotret dan mengunggah berkas, dirancang untuk dilakukan dari ponsel. Draf tersimpan otomatis sehingga dapat dilanjutkan kapan saja.'],
        ['Apakah operator desa dapat mendaftarkan saya?', 'Tidak. Pendaftaran dilakukan sendiri oleh calon penerima. Operator desa/kelurahan bertugas memverifikasi akun dan usulan yang masuk.'],
        ['Bagaimana saya mengetahui perkembangan usulan?', 'Setelah masuk, halaman status menampilkan riwayat setiap tahap beserta catatan bila ada berkas yang perlu diperbaiki. Anda juga menerima pemberitahuan setiap kali status berubah.'],
        ['Berapa kuota setiap desa?', 'Untuk Guru Ngaji, kuota ditetapkan per desa/kelurahan setiap tahun anggaran. Desa memilih usulan sesuai kuota tersebut sebelum diajukan ke kecamatan.'],
    ];
@endphp

@section('content')
{{-- HERO --}}
<section aria-labelledby="judul-hero" class="pola-geometris relative overflow-hidden bg-cream">
    <div aria-hidden="true" class="pointer-events-none absolute -top-32 -right-32 size-[28rem] rounded-full bg-gold-300/30 blur-3xl"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-40 -left-24 size-[26rem] rounded-full bg-brand-200/40 blur-3xl"></div>

    <div class="container-page relative grid items-center gap-12 py-14 md:py-20 lg:grid-cols-12 lg:py-24">
        <div class="lg:col-span-7">
            <p class="label-bagian">
                <span class="inline-block size-2 rounded-full bg-gold-500" aria-hidden="true"></span>
                SIMBINTAL &middot; Layanan daring Bagian Kesra
            </p>
            <h1 id="judul-hero" class="judul-hero mt-4">
                Insentif Guru Ngaji dan Petugas Pemulasaran Jenazah,
                <span class="relative whitespace-nowrap text-brand-700">
                    kini serba daring
                    <svg aria-hidden="true" viewBox="0 0 220 12" class="absolute -bottom-2 left-0 h-3 w-full text-gold-400" preserveAspectRatio="none"><path d="M2 9c40-6 120-8 216-3" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/></svg>
                </span>
            </h1>
            <p class="teks-lead mt-6 max-w-xl">
                Ajukan usulan dari ponsel, pantau setiap tahap verifikasi, dan ketahui hasilnya tanpa harus datang ke kantor.
                Berlaku untuk seluruh desa dan kelurahan di Kabupaten Tangerang.
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                @include('public.partials.tombol-simbintal')
                <a href="{{ route('layanan') }}" class="btn-ghost">
                    Syarat dan panduan
                    <x-heroicon-m-arrow-right class="size-5" aria-hidden="true" />
                </a>
            </div>
        </div>

        <div class="lg:col-span-5" aria-hidden="true">
            <div class="relative mx-auto max-w-sm lg:max-w-none">
                {{-- Ilustrasi dekoratif: gerbang lengkung, kitab terbuka, dan bintang --}}
                <svg viewBox="0 0 400 420" class="h-auto w-full drop-shadow-xl" role="presentation">
                    <defs>
                        <linearGradient id="g-lengkung" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0" stop-color="#17804a"/>
                            <stop offset="1" stop-color="#0d3d25"/>
                        </linearGradient>
                        <linearGradient id="g-kitab" x1="0" x2="1">
                            <stop offset="0" stop-color="#fbf1d6"/>
                            <stop offset="1" stop-color="#ffffff"/>
                        </linearGradient>
                    </defs>
                    <path d="M60 410V190C60 105 125 40 200 40s140 65 140 150v220z" fill="url(#g-lengkung)"/>
                    <path d="M88 410V196c0-70 50-126 112-126s112 56 112 126v214" fill="none" stroke="#e5b53d" stroke-opacity=".55" stroke-width="3"/>
                    <g fill="#e5b53d">
                        <path d="M200 96l9 21 21 9-21 9-9 21-9-21-21-9 21-9z"/>
                        <circle cx="144" cy="150" r="3" opacity=".7"/>
                        <circle cx="262" cy="138" r="2.5" opacity=".7"/>
                        <circle cx="240" cy="190" r="2" opacity=".6"/>
                    </g>
                    <g transform="translate(110 250)">
                        <path d="M90 22C66 6 30 2 0 8v92c30-6 66-2 90 14z" fill="url(#g-kitab)"/>
                        <path d="M90 22c24-16 60-20 90-14v92c-30-6-66-2-90 14z" fill="url(#g-kitab)"/>
                        <path d="M90 22v92" stroke="#c99a1f" stroke-width="3"/>
                        <g stroke="#a9e2c1" stroke-width="4" stroke-linecap="round">
                            <path d="M18 34h52M18 50h46M18 66h52M18 82h38"/>
                            <path d="M110 34h52M116 50h46M110 66h52M124 82h38"/>
                        </g>
                        <path d="M-6 116h192" stroke="#c99a1f" stroke-width="6" stroke-linecap="round"/>
                    </g>
                </svg>

                {{-- Kartu melayang: menggambarkan status usulan yang dapat dipantau --}}
                <div class="kartu absolute -left-2 top-10 hidden w-56 p-3 sm:block lg:-left-10">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex size-9 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-heroicon-s-check-badge class="size-5" /></span>
                        <div class="text-sm leading-tight">
                            <p class="font-semibold text-brand-900">Diverifikasi desa</p>
                            <p class="text-muted">Status usulan</p>
                        </div>
                    </div>
                </div>
                <div class="kartu absolute -right-2 bottom-16 hidden w-60 p-3 sm:block lg:-right-6">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex size-9 items-center justify-center rounded-full bg-gold-100 text-gold-500"><x-heroicon-s-device-phone-mobile class="size-5" /></span>
                        <div class="text-sm leading-tight">
                            <p class="font-semibold text-brand-900">Cukup dari ponsel</p>
                            <p class="text-muted">Foto berkas langsung</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Angka cakupan --}}
    <div class="container-page relative pb-14 md:pb-20">
        <ul class="grid grid-cols-1 gap-3 sm:grid-cols-3" aria-label="Cakupan layanan">
            @foreach ([['29', 'kecamatan', 'heroicon-o-map'], ['274', 'desa dan kelurahan', 'heroicon-o-home-modern'], ['2', 'program insentif', 'heroicon-o-gift']] as [$angka, $label, $ikon])
                <li class="kartu flex items-center gap-4 p-5">
                    <span class="ikon-bulat"><x-dynamic-component :component="$ikon" class="size-6" aria-hidden="true" /></span>
                    <p class="flex flex-col-reverse leading-tight">
                        <span class="mt-1 text-sm text-muted">{{ ucfirst($label) }}</span>
                        <strong class="font-display text-3xl font-extrabold text-brand-800">{{ $angka }}</strong>
                    </p>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- PROGRAM --}}
<section aria-labelledby="judul-program" class="py-16 md:py-24">
    <div class="container-page">
        <div class="max-w-2xl">
            <p class="label-bagian">Program</p>
            <h2 id="judul-program" class="judul-bagian mt-2">Dua program insentif</h2>
            <p class="teks-lead mt-3">Pilih program sesuai peran Anda di masyarakat. Setiap orang hanya dapat mengikuti satu program dalam satu tahun anggaran.</p>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-2">
            <article class="kartu-interaktif flex flex-col p-6 sm:p-8">
                <div class="flex items-start gap-4">
                    <span class="ikon-bulat size-14"><x-heroicon-o-book-open class="size-7" aria-hidden="true" /></span>
                    <div>
                        <h3 class="text-xl font-bold sm:text-2xl">Insentif Guru Ngaji</h3>
                        <p class="mt-1 text-sm font-medium text-brand-700">Ditetapkan dengan Keputusan Sekretaris Daerah</p>
                    </div>
                </div>
                <p class="mt-5 text-muted">Bagi guru ngaji yang mengajar di desa dan kelurahan. Usulan dipilih oleh desa sesuai kuota yang ditetapkan untuk setiap desa/kelurahan.</p>
                <ul class="mt-5 space-y-2 text-[0.975rem]">
                    <li class="flex gap-2"><x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0 text-brand-600" aria-hidden="true" />Data lama mengajar, jumlah murid, dan tempat mengajar</li>
                    <li class="flex gap-2"><x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0 text-brand-600" aria-hidden="true" />Kuota per desa/kelurahan setiap tahun anggaran</li>
                </ul>
                <a href="{{ route('program') }}" class="mt-auto inline-flex min-h-11 items-center gap-1 pt-6 font-semibold text-brand-700 hover:text-brand-900">
                    Selengkapnya<span class="sr-only"> tentang Insentif Guru Ngaji</span>
                    <x-heroicon-m-arrow-right class="size-5" aria-hidden="true" />
                </a>
            </article>

            <article class="kartu-interaktif flex flex-col p-6 sm:p-8">
                <div class="flex items-start gap-4">
                    <span class="ikon-bulat size-14 bg-gold-100 text-gold-500 ring-gold-300/50"><x-heroicon-o-hand-raised class="size-7" aria-hidden="true" /></span>
                    <div>
                        <h3 class="text-xl font-bold sm:text-2xl">Petugas Pemulasaran Jenazah</h3>
                        <p class="mt-1 text-sm font-medium text-brand-700">Ditetapkan dengan Keputusan Bupati</p>
                    </div>
                </div>
                <p class="mt-5 text-muted">Bagi petugas yang melayani pemulasaran jenazah di lingkungannya, sebagai penghargaan atas pengabdian kepada masyarakat.</p>
                <ul class="mt-5 space-y-2 text-[0.975rem]">
                    <li class="flex gap-2"><x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0 text-brand-600" aria-hidden="true" />Data pengalaman dan wilayah layanan</li>
                    <li class="flex gap-2"><x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0 text-brand-600" aria-hidden="true" />Diverifikasi berjenjang hingga kabupaten</li>
                </ul>
                <a href="{{ route('program') }}" class="mt-auto inline-flex min-h-11 items-center gap-1 pt-6 font-semibold text-brand-700 hover:text-brand-900">
                    Selengkapnya<span class="sr-only"> tentang Petugas Pemulasaran Jenazah</span>
                    <x-heroicon-m-arrow-right class="size-5" aria-hidden="true" />
                </a>
            </article>
        </div>
    </div>
</section>

{{-- ALUR --}}
<section aria-labelledby="judul-alur" class="bg-brand-50/60 py-16 md:py-24">
    <div class="container-page">
        <div class="max-w-2xl">
            <p class="label-bagian">Alur layanan</p>
            <h2 id="judul-alur" class="judul-bagian mt-2">Lima langkah sampai penetapan</h2>
            <p class="teks-lead mt-3">Setiap tahap tercatat, sehingga Anda selalu tahu usulan sedang berada di mana.</p>
        </div>

        <ol class="relative mt-12 grid gap-6 lg:grid-cols-5 lg:gap-4 lg:before:absolute lg:before:top-7 lg:before:right-[10%] lg:before:left-[10%] lg:before:h-0.5 lg:before:bg-gradient-to-r lg:before:from-brand-200 lg:before:via-gold-300 lg:before:to-brand-200 lg:before:content-[''] md:grid-cols-2">
            @foreach ($alur as $i => [$ikon, $judul, $teks])
                <li class="relative flex gap-4 lg:flex-col lg:items-center lg:text-center">
                    <span class="relative z-10 inline-flex size-14 shrink-0 items-center justify-center rounded-2xl bg-white text-brand-700 shadow-md ring-1 ring-brand-100">
                        <x-dynamic-component :component="$ikon" class="size-7" aria-hidden="true" />
                        <span class="absolute -top-2 -right-2 inline-flex size-6 items-center justify-center rounded-full bg-gold-400 text-xs font-bold text-brand-950">{{ $i + 1 }}</span>
                    </span>
                    <div>
                        <h3 class="text-lg font-bold lg:mt-4"><span class="sr-only">Langkah {{ $i + 1 }}: </span>{{ $judul }}</h3>
                        <p class="mt-1 text-[0.95rem] text-muted">{{ $teks }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- SYARAT BERKAS --}}
<section aria-labelledby="judul-berkas" class="py-16 md:py-24">
    <div class="container-page grid items-center gap-10 lg:grid-cols-2">
        <div>
            <p class="label-bagian">Persiapan</p>
            <h2 id="judul-berkas" class="judul-bagian mt-2">Siapkan lima berkas ini</h2>
            <p class="teks-lead mt-3">Foto langsung dengan kamera ponsel. Gambar akan diperkecil otomatis agar unggahan tetap ringan.</p>
            <a href="{{ route('layanan') }}" class="btn-outline mt-8">
                <x-heroicon-o-clipboard-document-list class="size-5" aria-hidden="true" />
                Lihat syarat lengkap
            </a>
        </div>
        <ul class="kartu divide-y divide-brand-100 p-2" aria-label="Daftar berkas wajib">
            @foreach ($berkas as [$ikon, $nama])
                <li class="flex items-center gap-4 p-4">
                    <span class="ikon-bulat size-11"><x-dynamic-component :component="$ikon" class="size-6" aria-hidden="true" /></span>
                    <span class="font-medium">{{ $nama }}</span>
                    <x-heroicon-s-check-circle class="ml-auto size-6 shrink-0 text-brand-500" aria-hidden="true" />
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- BERITA --}}
<section aria-labelledby="judul-berita" class="bg-cream py-16 md:py-24">
    <div class="container-page">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="label-bagian">Kabar terbaru</p>
                <h2 id="judul-berita" class="judul-bagian mt-2">Berita dan pengumuman</h2>
            </div>
            <a href="{{ route('berita') }}" class="inline-flex min-h-11 items-center gap-1 font-semibold text-brand-700 hover:text-brand-900">
                Semua berita <x-heroicon-m-arrow-right class="size-5" aria-hidden="true" />
            </a>
        </div>

        @if ($berita->isEmpty())
            <p class="kartu mt-8 p-8 text-center text-muted">Belum ada berita yang diterbitkan.</p>
        @else
            <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($berita as $b)
                    <li>
                        <article class="kartu-interaktif group relative flex h-full flex-col overflow-hidden">
                            <div class="aspect-[16/9] overflow-hidden bg-brand-100">
                                @if ($b->gambarUtama)
                                    <x-gambar :media="$b->gambarUtama" sizes="(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw" class="size-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-105" />
                                @else
                                    <div class="pola-geometris flex size-full items-center justify-center bg-brand-50" aria-hidden="true">
                                        <x-heroicon-o-newspaper class="size-12 text-brand-200" />
                                    </div>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <p class="text-sm text-muted"><time datetime="{{ $b->terbit_pada?->toDateString() }}">{{ $b->terbit_pada?->translatedFormat('j F Y') }}</time></p>
                                <h3 class="mt-2 text-lg font-bold leading-snug">
                                    <a href="{{ route('berita.detail', $b->slug) }}" class="after:absolute after:inset-0 hover:text-brand-700">{{ $b->judul }}</a>
                                </h3>
                                @if ($b->ringkasan)
                                    <p class="mt-2 line-clamp-3 text-[0.95rem] text-muted">{{ $b->ringkasan }}</p>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>

{{-- FAQ --}}
<section aria-labelledby="judul-tanya" class="py-16 md:py-24">
    <div class="container-page grid gap-10 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <p class="label-bagian">Bantuan</p>
            <h2 id="judul-tanya" class="judul-bagian mt-2">Pertanyaan yang sering diajukan</h2>
            <p class="teks-lead mt-3">Belum menemukan jawabannya? Baca panduan lengkap di halaman layanan.</p>
        </div>
        <div class="space-y-3 lg:col-span-8">
            @foreach ($tanya as [$soal, $jawab])
                <details class="kartu group open:ring-2 open:ring-brand-200">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 p-5 font-display text-lg font-semibold text-brand-900 [&::-webkit-details-marker]:hidden">
                        {{ $soal }}
                        <x-heroicon-m-plus class="size-6 shrink-0 text-brand-600 transition-transform group-open:rotate-45" aria-hidden="true" />
                    </summary>
                    <p class="px-5 pb-5 text-muted">{{ $jawab }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

{{-- AJAKAN --}}
<section aria-labelledby="judul-ajakan" class="pb-16 md:pb-24">
    <div class="container-page">
        <div class="pola-geometris-terang relative overflow-hidden rounded-3xl bg-brand-800 px-6 py-12 text-center sm:px-12 md:py-16">
            <div aria-hidden="true" class="pointer-events-none absolute -top-24 left-1/2 size-80 -translate-x-1/2 rounded-full bg-gold-400/25 blur-3xl"></div>
            <h2 id="judul-ajakan" class="relative mx-auto max-w-2xl font-display text-3xl font-bold text-white md:text-4xl">Siap mengajukan insentif?</h2>
            <p class="relative mx-auto mt-4 max-w-xl text-lg text-brand-100">Siapkan berkas Anda, lalu daftar sendiri dari ponsel. Prosesnya dapat dipantau sampai penetapan.</p>
            <div class="relative mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                @if (config('simbintal.pendaftaran_aktif'))
                    <a href="{{ url('/daftar') }}" class="btn-gold"><x-heroicon-o-user-plus class="size-5" aria-hidden="true" />Daftar sekarang</a>
                @else
                    <a href="{{ route('layanan') }}#pendaftaran" class="btn-gold"><x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />Lihat jadwal pendaftaran</a>
                @endif
                <a href="{{ route('layanan') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border-2 border-white/40 px-5 py-3 font-semibold text-white hover:bg-white/10">Baca panduan</a>
            </div>
        </div>
    </div>
</section>
@endsection
