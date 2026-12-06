@extends('app.layouts.app')

@section('title', 'Surat pengantar | SIMBINTAL')

@section('content')
<x-status-sesi />
<nav aria-label="Remah roti" class="mb-2 text-sm"><a href="{{ route('app.verifikasi-desa') }}" class="inline-flex min-h-11 items-center text-muted hover:text-brand-800 hover:underline">Verifikasi desa/kelurahan</a></nav>
<h1 class="judul-bagian">Surat pengantar: {{ $program->label() }}</h1>
<p class="mt-1 text-muted">Tahun anggaran {{ $tahun->tahun }}. Terpilih {{ $terpilih->count() }} dari {{ $kuota === null ? 'kuota belum ditetapkan' : ($kuota->jumlah ?? 'tanpa batas') }}.</p>

<div class="mt-6 space-y-6">
    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-daftar">
        <h2 id="judul-daftar" class="font-display text-lg font-bold text-brand-900">Usulan terpilih</h2>
        @if ($terpilih->isEmpty())
            <p class="mt-2 text-muted">Belum ada usulan dipilih.</p>
        @else
            <ol class="mt-3 list-decimal space-y-1 pl-6">@foreach ($terpilih as $u)<li>{{ $u->pemohon->pengguna->name }} ({{ $u->status->label() }})</li>@endforeach</ol>
        @endif
    </section>

    @if ($surat?->diajukan_pada)
        <p class="kartu p-5 font-semibold text-brand-900" role="status">Sudah diajukan ke kecamatan pada {{ $surat->diajukan_pada->translatedFormat('j F Y H:i') }}.</p>
    @elseif ($buka)
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-langkah">
            <h2 id="judul-langkah" class="font-display text-lg font-bold text-brand-900">Langkah pengajuan</h2>
            <ol class="mt-3 space-y-5">
                <li>
                    <p class="font-semibold">1. Buat surat pengantar</p>
                    <form method="post" action="{{ route('app.verifikasi-desa.surat.buat', $program->value) }}" class="mt-2">@csrf<button class="btn-outline" @disabled($terpilih->isEmpty())>Buat surat (PDF)</button></form>
                    @if ($urlDraf)<p class="mt-2 text-sm">@if (! $draf)<strong>Daftar berubah sejak surat dibuat; buat ulang.</strong> @endif<a href="{{ $urlDraf }}" target="_blank" rel="noopener" class="underline">Buka surat terakhir</a></p>@endif
                </li>
                <li>
                    <p class="font-semibold">2. Unggah surat bertanda tangan Kepala Desa/Lurah (PDF, maks 5 MB)</p>
                    <form method="post" enctype="multipart/form-data" action="{{ route('app.verifikasi-desa.surat.unggah', $program->value) }}" class="mt-2 flex flex-wrap items-center gap-3">
                        @csrf
                        <label for="surat" class="sr-only">Berkas surat bertanda tangan</label>
                        <input id="surat" type="file" name="surat" accept="application/pdf" required class="max-w-full text-sm">
                        <button class="btn-outline">Unggah</button>
                    </form>
                    @if ($ttd)<p class="mt-2 text-sm text-brand-900">Surat bertanda tangan sesuai daftar saat ini. <a href="{{ $urlTtd }}" target="_blank" rel="noopener" class="underline">Buka</a></p>@endif
                </li>
                <li>
                    <p class="font-semibold">3. Ajukan ke kecamatan</p>
                    <form method="post" action="{{ route('app.verifikasi-desa.ajukan', $program->value) }}" class="mt-2">@csrf<button class="btn-primary" @disabled(! $ttd) onclick="return confirm('Ajukan usulan terpilih ke kecamatan? Pilihan tidak dapat diubah lagi.')">Ajukan ke kecamatan</button></form>
                </li>
            </ol>
        </section>

        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-tutup">
            <h2 id="judul-tutup" class="font-display text-lg font-bold text-brand-900">Tutup pemilihan</h2>
            <p class="mt-1 text-muted">Usulan yang tidak terpilih akan berstatus "Tidak diajukan". Otomatis dilakukan setelah batas akhir.</p>
            <form method="post" action="{{ route('app.verifikasi-desa.tutup', $program->value) }}" class="mt-3">@csrf<button class="btn-outline" onclick="return confirm('Tutup pemilihan? Usulan yang tidak terpilih menjadi Tidak diajukan.')">Tutup pemilihan</button></form>
        </section>
    @else
        <p class="kartu p-5 text-muted" role="status">Tahap verifikasi desa/kelurahan untuk program ini sedang tidak dibuka.</p>
    @endif
</div>
@endsection
