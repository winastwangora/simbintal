@extends('public.layouts.app')

@section('title', 'Bagian Kesra Kabupaten Tangerang | SIMBINTAL')

@section('content')
<section class="bg-brand-50">
    <div class="container-page grid gap-8 py-14 md:grid-cols-2 md:py-20">
        <div class="flex flex-col justify-center gap-5">
            <p class="text-sm font-semibold uppercase tracking-wide text-brand-700">SIMBINTAL</p>
            <h1 class="text-3xl font-bold leading-tight text-brand-900 md:text-4xl">Insentif Guru Ngaji dan Petugas Pemulasaran Jenazah Kabupaten Tangerang</h1>
            <p class="text-lg text-muted">Ajukan usulan secara daring, pantau status verifikasi, dan ikuti prosesnya dari desa hingga penetapan SK.</p>
            <div class="flex flex-wrap gap-3">
                @include('public.partials.tombol-simbintal')
                <a href="{{ route('layanan') }}" class="btn-outline">Syarat dan panduan</a>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-3 self-center text-center">
            @foreach ([['29', 'Kecamatan'], ['274', 'Desa dan kelurahan'], ['2', 'Program insentif']] as [$angka, $label])
                <div class="rounded-xl bg-white p-4 shadow-sm">
                    <p class="text-3xl font-bold text-brand-700">{{ $angka }}</p>
                    <p class="text-xs text-muted">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="container-page py-14">
    <h2 class="mb-6 text-2xl font-bold text-brand-900">Program</h2>
    <div class="grid gap-5 md:grid-cols-2">
        <article class="rounded-xl border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-brand-900">Insentif Guru Ngaji</h3>
            <p class="mt-2 text-muted">Insentif bagi guru ngaji yang mengajar di desa dan kelurahan, ditetapkan melalui Keputusan Sekretaris Daerah.</p>
        </article>
        <article class="rounded-xl border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-brand-900">Petugas Pemulasaran Jenazah</h3>
            <p class="mt-2 text-muted">Insentif bagi petugas pemulasaran jenazah, ditetapkan melalui Keputusan Bupati.</p>
        </article>
    </div>
</section>

<section class="bg-gray-50">
    <div class="container-page py-14">
        <h2 class="mb-6 text-2xl font-bold text-brand-900">Alur layanan</h2>
        <ol class="grid gap-4 md:grid-cols-4">
            @foreach (['Buat akun dan verifikasi', 'Isi usulan dan unggah berkas', 'Verifikasi desa, kecamatan, dan kabupaten', 'Penetapan SK'] as $i => $langkah)
                <li class="rounded-xl bg-white p-5 shadow-sm">
                    <span class="mb-2 inline-flex size-8 items-center justify-center rounded-full bg-gold-400 font-bold text-brand-900">{{ $i + 1 }}</span>
                    <p class="font-medium">{{ $langkah }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="container-page py-14">
    <h2 class="mb-6 text-2xl font-bold text-brand-900">Berita terbaru</h2>
    @forelse ($berita as $b)
        <article class="border-b border-gray-200 py-4">
            <p class="text-xs text-muted">{{ $b->terbit_pada?->translatedFormat('j F Y') }}</p>
            <h3 class="text-lg font-semibold"><a class="text-brand-700 hover:underline" href="{{ route('berita.detail', $b->slug) }}">{{ $b->judul }}</a></h3>
        </article>
    @empty
        <p class="text-muted">Belum ada berita yang diterbitkan.</p>
    @endforelse
</section>
@endsection
