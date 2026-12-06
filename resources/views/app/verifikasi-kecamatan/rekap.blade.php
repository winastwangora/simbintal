@extends('app.layouts.app')

@section('title', 'Rekap kecamatan | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala ikon="document-chart-bar" :jejak="[['Verifikasi kecamatan', route('app.verifikasi-kecamatan')], ['Rekap dan Berita Acara', null]]">
    <x-slot:judul>Rekap dan Berita Acara: {{ $program->label() }}</x-slot:judul>
    <x-slot:sub>Tahun anggaran {{ $tahun->tahun }}. {{ $direkomendasikan->count() }} usulan direkomendasikan; {{ $belumFinal }} belum berkeputusan akhir.</x-slot:sub>
</x-app.kepala>

<div class="space-y-6">
    <section class="panel" aria-labelledby="judul-daftar">
        <div class="panel-kepala"><h2 id="judul-daftar" class="font-display text-lg font-semibold text-brand-900">Usulan direkomendasikan</h2></div>
        <div class="panel-isi">
        @if ($direkomendasikan->isEmpty())
            <p class="mt-2 text-muted">Belum ada.</p>
        @else
            <ol class="list-decimal space-y-1.5 pl-6 marker:font-semibold marker:text-brand-700">@foreach ($direkomendasikan as $u)<li>{{ $u->pemohon->pengguna->name }}</li>@endforeach</ol>
        @endif
        </div>
    </section>

    @if ($rekap?->ditutup())
        <div class="flex flex-wrap items-center gap-3 rounded-[var(--radius-card)] border border-emerald-200 bg-emerald-50 p-5 font-semibold text-emerald-950" role="status"><x-heroicon-s-check-circle class="size-6 shrink-0 text-emerald-700" aria-hidden="true" /><span>Rekap ditutup pada {{ $rekap->ditutup_pada?->translatedFormat('j F Y H:i') }}.@if ($urlTtd) </span><a href="{{ $urlTtd }}" target="_blank" rel="noopener" class="baris-tautan"><x-heroicon-o-paper-clip class="size-5 shrink-0 text-brand-600" aria-hidden="true" />Berita Acara bertanda tangan</a><span>@endif</span></div>
    @else
        <section class="panel" aria-labelledby="judul-langkah">
        <div class="panel-kepala"><h2 id="judul-langkah" class="font-display text-lg font-semibold text-brand-900">Langkah penutupan</h2></div>
        <div class="panel-isi">
            @if ($belumFinal > 0)<p class="mt-2 text-muted" role="status">Rekap baru dapat ditutup setelah seluruh usulan berkeputusan akhir.</p>@endif
            <ol class="mt-3 space-y-5">
                <li>
                    <p class="font-semibold">1. Buat Berita Acara</p>
                    <form method="post" action="{{ route('app.verifikasi-kecamatan.ba.buat', $program->value) }}" class="mt-2">@csrf<button class="btn-outline" @disabled($belumFinal > 0 || $direkomendasikan->isEmpty())>Buat Berita Acara (PDF)</button></form>
                    @if ($urlDraf)<p class="mt-2 text-sm">@if (! $draf)<strong>Daftar berubah sejak dibuat; buat ulang.</strong> @endif<a href="{{ $urlDraf }}" target="_blank" rel="noopener" class="baris-tautan"><x-heroicon-o-paper-clip class="size-5 shrink-0 text-brand-600" aria-hidden="true" />Buka Berita Acara terakhir</a></p>@endif
                </li>
                <li>
                    <p class="font-semibold">2. Unggah Berita Acara bertanda tangan (PDF, maks 5 MB)</p>
                    <form method="post" enctype="multipart/form-data" action="{{ route('app.verifikasi-kecamatan.ba.unggah', $program->value) }}" class="mt-2 flex flex-wrap items-center gap-3">
                        @csrf
                        <label for="ba" class="sr-only">Berkas Berita Acara bertanda tangan</label>
                        <input id="ba" type="file" name="berita_acara" accept="application/pdf" required class="max-w-full text-sm">
                        <button class="btn-outline">Unggah</button>
                    </form>
                    @if ($ttd)<p class="mt-2 text-sm text-brand-900">Sesuai daftar saat ini. <a href="{{ $urlTtd }}" target="_blank" rel="noopener" class="baris-tautan"><x-heroicon-o-paper-clip class="size-5 shrink-0 text-brand-600" aria-hidden="true" />Buka</a></p>@endif
                </li>
                <li>
                    <p class="font-semibold">3. Tutup rekap</p>
                    <form method="post" action="{{ route('app.verifikasi-kecamatan.tutup', $program->value) }}" class="mt-2">@csrf<button class="btn-primary" @disabled(! $ttd || $belumFinal > 0) onclick="return confirm('Tutup rekap? Keputusan kecamatan tidak dapat diubah lagi.')">Tutup rekap</button></form>
                </li>
            </ol>
        </div>
    </section>
    @endif
</div>
@endsection
