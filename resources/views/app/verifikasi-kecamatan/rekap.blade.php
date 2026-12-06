@extends('app.layouts.app')

@section('title', 'Rekap kecamatan | SIMBINTAL')

@section('content')
<x-status-sesi />
<nav aria-label="Remah roti" class="mb-2 text-sm"><a href="{{ route('app.verifikasi-kecamatan') }}" class="inline-flex min-h-11 items-center text-muted hover:text-brand-800 hover:underline">Verifikasi kecamatan</a></nav>
<h1 class="judul-bagian">Rekap dan Berita Acara: {{ $program->label() }}</h1>
<p class="mt-1 text-muted">Tahun anggaran {{ $tahun->tahun }}. {{ $direkomendasikan->count() }} usulan direkomendasikan; {{ $belumFinal }} belum berkeputusan akhir.</p>

<div class="mt-6 space-y-6">
    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-daftar">
        <h2 id="judul-daftar" class="font-display text-lg font-bold text-brand-900">Usulan direkomendasikan</h2>
        @if ($direkomendasikan->isEmpty())
            <p class="mt-2 text-muted">Belum ada.</p>
        @else
            <ol class="mt-3 list-decimal space-y-1 pl-6">@foreach ($direkomendasikan as $u)<li>{{ $u->pemohon->pengguna->name }}</li>@endforeach</ol>
        @endif
    </section>

    @if ($rekap?->ditutup())
        <p class="kartu p-5 font-semibold text-brand-900" role="status">Rekap ditutup pada {{ $rekap->ditutup_pada?->translatedFormat('j F Y H:i') }}.@if ($urlTtd) <a href="{{ $urlTtd }}" target="_blank" rel="noopener" class="underline">Berita Acara bertanda tangan</a>@endif</p>
    @else
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-langkah">
            <h2 id="judul-langkah" class="font-display text-lg font-bold text-brand-900">Langkah penutupan</h2>
            @if ($belumFinal > 0)<p class="mt-2 text-muted" role="status">Rekap baru dapat ditutup setelah seluruh usulan berkeputusan akhir.</p>@endif
            <ol class="mt-3 space-y-5">
                <li>
                    <p class="font-semibold">1. Buat Berita Acara</p>
                    <form method="post" action="{{ route('app.verifikasi-kecamatan.ba.buat', $program->value) }}" class="mt-2">@csrf<button class="btn-outline" @disabled($belumFinal > 0 || $direkomendasikan->isEmpty())>Buat Berita Acara (PDF)</button></form>
                    @if ($urlDraf)<p class="mt-2 text-sm">@if (! $draf)<strong>Daftar berubah sejak dibuat; buat ulang.</strong> @endif<a href="{{ $urlDraf }}" target="_blank" rel="noopener" class="underline">Buka Berita Acara terakhir</a></p>@endif
                </li>
                <li>
                    <p class="font-semibold">2. Unggah Berita Acara bertanda tangan (PDF, maks 5 MB)</p>
                    <form method="post" enctype="multipart/form-data" action="{{ route('app.verifikasi-kecamatan.ba.unggah', $program->value) }}" class="mt-2 flex flex-wrap items-center gap-3">
                        @csrf
                        <label for="ba" class="sr-only">Berkas Berita Acara bertanda tangan</label>
                        <input id="ba" type="file" name="berita_acara" accept="application/pdf" required class="max-w-full text-sm">
                        <button class="btn-outline">Unggah</button>
                    </form>
                    @if ($ttd)<p class="mt-2 text-sm text-brand-900">Sesuai daftar saat ini. <a href="{{ $urlTtd }}" target="_blank" rel="noopener" class="underline">Buka</a></p>@endif
                </li>
                <li>
                    <p class="font-semibold">3. Tutup rekap</p>
                    <form method="post" action="{{ route('app.verifikasi-kecamatan.tutup', $program->value) }}" class="mt-2">@csrf<button class="btn-primary" @disabled(! $ttd || $belumFinal > 0) onclick="return confirm('Tutup rekap? Keputusan kecamatan tidak dapat diubah lagi.')">Tutup rekap</button></form>
                </li>
            </ol>
        </section>
    @endif
</div>
@endsection
