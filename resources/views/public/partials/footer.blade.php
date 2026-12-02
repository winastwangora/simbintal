<footer class="pola-geometris-terang mt-auto bg-brand-950 text-brand-100">
    <div class="pita-logo" aria-hidden="true"></div>
    <div class="container-page grid gap-10 py-14 md:grid-cols-12">
        <div class="md:col-span-5">
            <a href="{{ route('beranda') }}" class="inline-flex items-center gap-3 rounded-lg">
                <span class="rounded-xl bg-white p-1.5">@include('public.partials.logo', ['kelas' => 'h-12', 'alt' => ''])</span>
                <span class="flex flex-col leading-tight">
                    <span class="font-display text-lg font-bold text-white">{{ config('simbintal.instansi.nama') }}</span>
                    <span class="text-sm text-brand-200">{{ config('simbintal.instansi.induk') }}</span>
                </span>
            </a>
            <p class="mt-5 max-w-md text-[0.95rem] leading-relaxed text-brand-100">
                SIMBINTAL membantu pengajuan insentif Guru Ngaji dan Petugas Pemulasaran Jenazah secara daring,
                dari pendaftaran hingga penetapan keputusan.
            </p>
        </div>

        <nav aria-label="Tautan layanan" class="md:col-span-3">
            <h2 class="font-display text-base font-semibold text-white">Layanan</h2>
            <ul class="mt-4 space-y-1">
                @foreach ([['Syarat dan panduan', route('layanan')], ['Program insentif', route('program')], ['Unduhan formulir', route('unduhan')], ['Cari informasi', route('cari')]] as [$label, $url])
                    <li><a href="{{ $url }}" class="inline-flex min-h-11 items-center hover:text-white hover:underline">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <nav aria-label="Tautan informasi" class="md:col-span-4">
            <h2 class="font-display text-base font-semibold text-white">Informasi</h2>
            <ul class="mt-4 space-y-1">
                @foreach ([['Profil Bagian Kesra', route('profil')], ['Berita dan pengumuman', route('berita')], ['Agenda kegiatan', route('agenda')], ['Galeri', route('galeri')]] as [$label, $url])
                    <li><a href="{{ $url }}" class="inline-flex min-h-11 items-center hover:text-white hover:underline">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
    </div>
    <div class="border-t border-white/10">
        <div class="container-page flex flex-col gap-2 py-6 text-sm text-brand-200 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} Pemerintah Kabupaten Tangerang. Hak cipta dilindungi.</p>
            <p>Bagian Kesejahteraan Rakyat, Sekretariat Daerah</p>
        </div>
    </div>
</footer>
