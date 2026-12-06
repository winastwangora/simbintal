@extends('app.layouts.app')

@section('title', 'Surat pengantar | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala ikon="envelope" :jejak="[['Verifikasi desa/kelurahan', route('app.verifikasi-desa')], ['Surat pengantar', null]]">
    <x-slot:judul>Surat pengantar: {{ $program->label() }}</x-slot:judul>
    <x-slot:sub>Tahun anggaran {{ $tahun->tahun }}. Terpilih {{ $terpilih->count() }} dari {{ $kuota === null ? 'kuota belum ditetapkan' : ($kuota->jumlah ?? 'tanpa batas') }}.</x-slot:sub>
</x-app.kepala>

<div class="space-y-6">
    <section class="panel" aria-labelledby="judul-daftar">
        <div class="panel-kepala"><h2 id="judul-daftar" class="font-display text-lg font-semibold text-brand-900">Usulan terpilih</h2></div>
        <div class="panel-isi">
        @if ($terpilih->isEmpty())
            <p class="mt-2 text-muted">Belum ada usulan dipilih.</p>
        @else
            <ol class="list-decimal space-y-1.5 pl-6 marker:font-semibold marker:text-brand-700">@foreach ($terpilih as $u)<li>{{ $u->pemohon->pengguna->name }} ({{ $u->status->label() }})</li>@endforeach</ol>
        @endif
        </div>
    </section>

    @if ($surat?->diajukan_pada)
        <div class="flex flex-wrap items-center gap-3 rounded-[var(--radius-card)] border border-emerald-200 bg-emerald-50 p-5 font-semibold text-emerald-950" role="status"><x-heroicon-s-check-circle class="size-6 shrink-0 text-emerald-700" aria-hidden="true" /><span>Sudah diajukan ke kecamatan pada {{ $surat->diajukan_pada->translatedFormat('j F Y H:i') }}.</span></div>
    @elseif ($buka)
        <section class="panel" aria-labelledby="judul-langkah">
        <div class="panel-kepala"><h2 id="judul-langkah" class="font-display text-lg font-semibold text-brand-900">Langkah pengajuan</h2></div>
        <div class="panel-isi">
            <ol class="mt-3 space-y-5">
                <li>
                    <p class="font-semibold">1. Buat surat pengantar</p>
                    <form method="post" action="{{ route('app.verifikasi-desa.surat.buat', $program->value) }}" class="mt-2">@csrf<button class="btn-outline" @disabled($terpilih->isEmpty())>Buat surat (PDF)</button></form>
                    @if ($urlDraf)<p class="mt-2 text-sm">@if (! $draf)<strong>Daftar berubah sejak surat dibuat; buat ulang.</strong> @endif<a href="{{ $urlDraf }}" target="_blank" rel="noopener" class="baris-tautan"><x-heroicon-o-paper-clip class="size-5 shrink-0 text-brand-600" aria-hidden="true" />Buka surat terakhir</a></p>@endif
                </li>
                <li>
                    <p class="font-semibold">2. Unggah surat bertanda tangan Kepala Desa/Lurah (PDF, maks 5 MB)</p>
                    <form method="post" enctype="multipart/form-data" action="{{ route('app.verifikasi-desa.surat.unggah', $program->value) }}" class="mt-2 flex flex-wrap items-center gap-3">
                        @csrf
                        <label for="surat" class="sr-only">Berkas surat bertanda tangan</label>
                        <input id="surat" type="file" name="surat" accept="application/pdf" required class="max-w-full text-sm">
                        <button class="btn-outline">Unggah</button>
                    </form>
                    @if ($ttd)<p class="mt-2 text-sm text-brand-900">Surat bertanda tangan sesuai daftar saat ini. <a href="{{ $urlTtd }}" target="_blank" rel="noopener" class="baris-tautan"><x-heroicon-o-paper-clip class="size-5 shrink-0 text-brand-600" aria-hidden="true" />Buka</a></p>@endif
                </li>
                <li>
                    <p class="font-semibold">3. Ajukan ke kecamatan</p>
                    <form method="post" action="{{ route('app.verifikasi-desa.ajukan', $program->value) }}" class="mt-2">@csrf<button class="btn-primary" @disabled(! $ttd) onclick="return confirm('Ajukan usulan terpilih ke kecamatan? Pilihan tidak dapat diubah lagi.')">Ajukan ke kecamatan</button></form>
                </li>
            </ol>
        </div>
    </section>

        <section class="panel" aria-labelledby="judul-tutup">
        <div class="panel-kepala"><h2 id="judul-tutup" class="font-display text-lg font-semibold text-brand-900">Tutup pemilihan</h2></div>
        <div class="panel-isi">
            <p class="mt-1 text-muted">Usulan yang tidak terpilih akan berstatus "Tidak diajukan". Otomatis dilakukan setelah batas akhir.</p>
            <form method="post" action="{{ route('app.verifikasi-desa.tutup', $program->value) }}" class="mt-3">@csrf<button class="btn-outline" onclick="return confirm('Tutup pemilihan? Usulan yang tidak terpilih menjadi Tidak diajukan.')">Tutup pemilihan</button></form>
        </div>
    </section>
    @else
        <x-app.kosong ikon="lock-closed" judul="Tahap belum dibuka">Tahap verifikasi desa/kelurahan untuk program ini sedang tidak dibuka.</x-app.kosong>
    @endif
</div>
@endsection
