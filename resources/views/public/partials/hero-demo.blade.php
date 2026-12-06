@php
    // Contoh tampilan (data fiktif) yang menggambarkan perjalanan usulan sesuai alur PRD.
    $tahap = [
        ['heroicon-o-paper-airplane', 'Usulan dikirim', 'Pemohon mengirim formulir dan lima berkas dari ponsel.'],
        ['heroicon-o-home-modern', 'Diajukan desa', 'Desa memilih usulan sesuai kuota dan melampirkan surat pengantar.'],
        ['heroicon-o-building-office-2', 'Rekomendasi kecamatan', 'Kasi PMD memverifikasi, Camat dan MUI kecamatan memberi rekomendasi.'],
        ['heroicon-o-shield-check', 'Validasi kabupaten', 'Bagian Kesra memvalidasi dan MUI kabupaten memberi persetujuan.'],
        ['heroicon-o-document-check', 'SK ditetapkan', 'Nama penerima tercantum dalam surat keputusan.'],
    ];
    $program = [
        'guru_ngaji' => ['Guru Ngaji', 'AF', 'Ahmad Fauzi', 'Mengajar 8 tahun · 25 murid', 'heroicon-s-book-open'],
        'pemulasaran' => ['Pemulasaran Jenazah', 'SA', 'Siti Aminah', 'Pengalaman 6 tahun · 1 desa', 'heroicon-s-hand-raised'],
    ];
    $awal = 2; // tahap aktif sebelum JavaScript berjalan
@endphp

<div class="hero-demo mx-auto w-full max-w-[30rem]" data-hero-demo data-tahap="{{ $awal }}" data-program="guru_ngaji">
    <div class="hero-panggung relative sm:aspect-[480/620]">
    {{-- Latar dekoratif: gerbang lengkung, bintang, rehal (penyangga kitab), dan cahaya. --}}
    <svg aria-hidden="true" focusable="false" viewBox="0 0 480 620" class="pointer-events-none absolute inset-0 hidden h-full w-full sm:block">
        <defs>
            <linearGradient id="hl-lengkung" x1="0" x2="0" y1="0" y2="1">
                <stop offset="0" stop-color="#c23a9e"/>
                <stop offset="1" stop-color="#4f113d"/>
            </linearGradient>
            <radialGradient id="hl-cahaya" cx=".5" cy=".5" r=".5">
                <stop offset="0" stop-color="#f7b3e1" stop-opacity=".6"/>
                <stop offset="1" stop-color="#f7b3e1" stop-opacity="0"/>
            </radialGradient>
            <pattern id="hl-pola" width="28" height="28" patternUnits="userSpaceOnUse">
                <path d="M14 3l3.3 7.7L25 14l-7.7 3.3L14 25l-3.3-7.7L3 14l7.7-3.3z" fill="none" stroke="#ffffff" stroke-opacity=".1" stroke-width="1"/>
            </pattern>
            <clipPath id="hl-potong"><path d="M18 620V260C18 160 80 86 160 86s142 74 142 174v360z"/></clipPath>
        </defs>
        <circle cx="160" cy="220" r="190" fill="url(#hl-cahaya)"/>
        <path d="M18 620V260C18 160 80 86 160 86s142 74 142 174v360z" fill="url(#hl-lengkung)"/>
        <rect x="0" y="80" width="320" height="540" fill="url(#hl-pola)" clip-path="url(#hl-potong)"/>
        <path d="M44 620V266c0-84 52-150 116-150s116 66 116 150v354" fill="none" stroke="#f08cd0" stroke-opacity=".6" stroke-width="2.5"/>
        <g class="hero-bintang" fill="#f08cd0">
            <path d="M160 150l9 21 21 9-21 9-9 21-9-21-21-9 21-9z"/>
        </g>
        <g fill="#f7b3e1">
            <circle class="hero-kerlip" cx="88" cy="214" r="3"/>
            <circle class="hero-kerlip [animation-delay:1.2s]" cx="226" cy="196" r="2.5"/>
            <circle class="hero-kerlip [animation-delay:2.1s]" cx="214" cy="262" r="2"/>
            <circle class="hero-kerlip [animation-delay:.6s]" cx="104" cy="290" r="2"/>
        </g>
        {{-- Rehal (penyangga kitab) dengan kitab terbuka --}}
        <g transform="translate(66 498)">
            <path d="M94 6C72-6 36-8 4 0v42c32-8 68-6 90 8z" fill="#fdf2fa"/>
            <path d="M94 6c22-12 58-14 90-6v42c-32-8-68-6-90 8z" fill="#ffffff"/>
            <path d="M94 6v44" stroke="#0c226f" stroke-width="2.5"/>
            <g stroke="#e6c6ea" stroke-width="3" stroke-linecap="round"><path d="M20 16h52M20 28h46M116 16h52M122 28h46"/></g>
            <path d="M16 56l78 32 78-32M54 72l-26 22M134 72l26 22" fill="none" stroke="#0c226f" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
        </g>
    </svg>

    {{-- Ponsel: contoh tampilan status usulan --}}
    <div class="hero-ponsel relative z-10 mx-auto w-[17.5rem] lg:mr-0 lg:ml-auto rounded-[2.4rem] bg-brand-950 p-2.5 shadow-2xl ring-1 ring-black/10 sm:w-[18.5rem]" data-hero-ponsel>
        <div class="overflow-hidden rounded-[1.9rem] bg-white">
            <div class="flex items-center justify-between bg-brand-800 px-4 pt-3 pb-3 text-white">
                <span class="flex items-center gap-2">
                    <img src="{{ asset('images/logo-tangerang-gemilang.png') }}" alt="" class="h-6 w-auto rounded-sm bg-white px-1 py-0.5" width="360" height="182">
                    <span class="font-display text-sm font-bold tracking-wide">SIMBINTAL</span>
                </span>
                <span class="rounded-full bg-white/15 px-2 py-0.5 text-[0.7rem] font-semibold">Contoh tampilan</span>
            </div>

            <div class="space-y-3 p-3.5">
                {{-- Pilihan program --}}
                <div class="grid grid-cols-2 gap-1 rounded-xl bg-brand-50 p-1" role="group" aria-label="Pilih contoh program">
                    @foreach ($program as $kunci => [$nama])
                        <button type="button" data-program-pilih="{{ $kunci }}" aria-pressed="{{ $kunci === 'guru_ngaji' ? 'true' : 'false' }}"
                                class="min-h-11 rounded-lg px-2 text-[0.8rem] leading-tight font-semibold text-brand-800 transition-colors aria-pressed:bg-white aria-pressed:shadow-sm hover:bg-white/70">
                            {{ $nama }}
                        </button>
                    @endforeach
                </div>

                {{-- Kartu pemohon --}}
                @foreach ($program as $kunci => [$nama, $inisial, $orang, $detail, $ikon])
                    <div data-program-kartu="{{ $kunci }}" @if ($kunci !== 'guru_ngaji') hidden @endif class="flex items-center gap-3 rounded-xl border border-brand-100 p-3">
                        <span class="relative inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-aksen-100 font-display text-sm font-bold text-brand-900">
                            {{ $inisial }}
                            <span class="absolute -right-1 -bottom-1 inline-flex size-5 items-center justify-center rounded-full bg-brand-700 text-white ring-2 ring-white">
                                <x-dynamic-component :component="$ikon" class="size-3" aria-hidden="true" />
                            </span>
                        </span>
                        <span class="min-w-0 leading-tight">
                            <span class="block truncate font-semibold text-brand-900">{{ $orang }}</span>
                            <span class="block text-xs text-muted">{{ $detail }}</span>
                        </span>
                    </div>
                @endforeach

                {{-- Bilah kemajuan --}}
                <div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-brand-900">Status usulan</span>
                        <span class="text-muted"><span data-tahap-nomor>{{ $awal + 1 }}</span>/{{ count($tahap) }}</span>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-brand-100">
                        <div data-tahap-bilah class="h-full rounded-full bg-gradient-to-r from-brand-500 to-aksen-400 transition-[width] duration-700 ease-out" style="width: {{ (($awal + 1) / count($tahap)) * 100 }}%"></div>
                    </div>
                </div>

                {{-- Linimasa tahap: tiap tahap adalah tombol --}}
                <ol class="relative space-y-0.5" aria-label="Tahapan usulan">
                    @foreach ($tahap as $i => [$ikon, $judul])
                        <li>
                            <button type="button" data-tahap-tombol="{{ $i }}"
                                    @if ($i === $awal) aria-current="step" @endif
                                    class="hero-tahap group flex w-full min-h-11 items-center gap-2.5 rounded-lg px-1.5 py-1 text-left text-[0.85rem] transition-colors hover:bg-brand-50"
                                    data-keadaan="{{ $i < $awal ? 'selesai' : ($i === $awal ? 'aktif' : 'menunggu') }}">
                                <span class="hero-tahap-ikon relative inline-flex size-7 shrink-0 items-center justify-center rounded-full">
                                    <x-heroicon-m-check class="hero-ikon-selesai size-4" aria-hidden="true" />
                                    <x-dynamic-component :component="$ikon" class="hero-ikon-tahap size-4" aria-hidden="true" />
                                </span>
                                <span class="hero-tahap-teks">{{ $judul }}</span>
                                <span class="sr-only hero-tahap-sr">{{ $i < $awal ? '(selesai)' : ($i === $awal ? '(sedang berlangsung)' : '(belum)') }}</span>
                            </button>
                        </li>
                    @endforeach
                </ol>

                {{-- Keterangan tahap aktif --}}
                <p data-tahap-keterangan class="min-h-[3.25rem] rounded-xl bg-cream p-3 text-xs leading-relaxed text-ink">{{ $tahap[$awal][2] }}</p>
            </div>
        </div>
    </div>

    {{-- Kartu melayang (dekoratif) --}}
    <div aria-hidden="true" class="hero-melayang kartu absolute top-[44%] -left-[2%] z-20 hidden w-[36%] p-3 lg:block">
        <div class="flex items-center gap-3">
            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-heroicon-s-bell-alert class="size-5" /></span>
            <span class="text-sm leading-tight">
                <span class="block font-semibold text-brand-900">Status berubah</span>
                <span class="block text-muted" data-tahap-notif>{{ $tahap[$awal][1] }}</span>
            </span>
        </div>
    </div>
    <div aria-hidden="true" class="hero-melayang kartu absolute top-[66%] left-0 z-20 hidden w-[34%] p-3 [animation-delay:1.5s] lg:block">
        <div class="flex items-center gap-3">
            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-aksen-100 text-aksen-500"><x-heroicon-s-camera class="size-5" /></span>
            <span class="text-sm leading-tight">
                <span class="block font-semibold text-brand-900">5 berkas</span>
                <span class="block text-muted">difoto dari ponsel</span>
            </span>
        </div>
    </div>

    </div>

    {{-- Kontrol: putar/jeda (WCAG 2.2.2) dan petunjuk, di luar panggung agar selalu di atas latar terang --}}
    <div class="relative z-10 mt-5 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-sm text-muted sm:justify-end">
        <button type="button" data-hero-putar aria-pressed="false" hidden
                class="inline-flex min-h-11 items-center gap-2 rounded-full border border-brand-200 bg-white px-4 font-semibold whitespace-nowrap text-brand-800 shadow-sm hover:bg-brand-50">
            <x-heroicon-s-pause class="size-4 hero-ikon-jeda" aria-hidden="true" />
            <x-heroicon-s-play class="size-4 hero-ikon-putar" aria-hidden="true" />
            <span data-hero-putar-label>Jeda animasi</span>
        </button>
        <span class="hidden sm:inline">Ketuk tahap untuk melihat penjelasannya</span>
    </div>

    <p class="sr-only" aria-live="polite" data-hero-umumkan></p>

    <script type="application/json" data-hero-data>@json(['tahap' => array_map(fn ($t) => ['judul' => $t[1], 'keterangan' => $t[2]], $tahap)])</script>
</div>
