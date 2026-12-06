@extends('app.layouts.app')

@section('title', 'Detail usulan | SIMBINTAL')

@section('content')
@php($S = \App\Modules\Usulan\Enums\StatusUsulan::class)
<x-status-sesi />
<nav aria-label="Remah roti" class="mb-2 text-sm"><a href="{{ route('app.verifikasi-kabupaten') }}" class="inline-flex min-h-11 items-center text-muted hover:text-brand-800 hover:underline">Validasi kabupaten</a></nav>
<h1 class="judul-bagian">{{ $pemohon->pengguna->name }}</h1>
<p class="mt-1 text-muted">{{ $usulan->program->label() }} &middot; {{ $usulan->desaKelurahan->nama }}, Kec. {{ $usulan->desaKelurahan->kecamatan->nama }} &middot; {{ $usulan->status->label() }}</p>

<div class="mt-6 space-y-6">
    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-data">
        <h2 id="judul-data" class="font-display text-lg font-bold text-brand-900">Data dan berkas</h2>
        <dl class="mt-3 grid gap-2 sm:grid-cols-2">
            <div><dt class="text-sm text-muted">NIK</dt><dd class="font-semibold">{{ $pemohon->nik }}</dd></div>
            @foreach ($usulan->data_program ?? [] as $k => $v)
                <div><dt class="text-sm text-muted">{{ str_replace('_', ' ', $k) }}</dt><dd class="font-semibold">{{ $v }}</dd></div>
            @endforeach
        </dl>
        <ul class="mt-3 space-y-1">@foreach ($usulan->berkas as $b)<li><a href="{{ $urlBerkas[$b->jenis->value] }}" target="_blank" rel="noopener" class="underline">{{ $b->jenis->label() }}</a></li>@endforeach</ul>
    </section>

    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-validasi">
        <h2 id="judul-validasi" class="font-display text-lg font-bold text-brand-900">Hasil validasi</h2>
        @if ($validasi->isEmpty())<p class="mt-2 text-muted">Belum ada hasil validasi.</p>
        @else
            <ul class="mt-3 space-y-2">@foreach ($validasi as $h)<li class="flex items-start gap-2 text-sm"><span class="shrink-0 rounded-full border-2 px-2 py-0.5 font-semibold {{ $h->hasil->value === 'diblokir' ? 'border-red-700 text-red-800' : ($h->hasil->value === 'lolos' ? 'border-brand-600 text-brand-900' : 'border-aksen-500 text-ink') }}">{{ $h->hasil->label() }}</span><span>{{ $h->pesan }}</span></li>@endforeach</ul>
        @endif
    </section>

    @if ($keputusan->isNotEmpty())
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-keputusan">
            <h2 id="judul-keputusan" class="font-display text-lg font-bold text-brand-900">Keputusan sebelumnya</h2>
            <ul class="mt-3 space-y-1 text-sm">@foreach ($keputusan as $k)<li>{{ $k->created_at?->translatedFormat('j F Y H:i') }} &middot; {{ str_replace('_', ' ', $k->jenjang) }}: <strong>{{ str_replace('_', ' ', $k->keputusan) }}</strong>@if ($k->catatan) &mdash; {{ $k->catatan }}@endif</li>@endforeach</ul>
        </section>
    @endif

    @if (! $mui && $usulan->status === $S::DirekomendasikanKecamatan)
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-putus">
            <h2 id="judul-putus" class="font-display text-lg font-bold text-brand-900">Keputusan validasi Kesra</h2>
            <form method="post" action="{{ route('app.verifikasi-kabupaten.putuskan', $usulan->ulid) }}" class="mt-3 space-y-3">
                @csrf
                <fieldset><legend class="sr-only">Keputusan</legend>
                    @foreach (['disetujui' => 'Disetujui', 'perlu_revisi' => 'Perlu revisi', 'ditolak' => 'Ditolak'] as $v => $l)<label class="mr-4 inline-flex min-h-11 items-center gap-2"><input type="radio" name="keputusan" value="{{ $v }}" required> {{ $l }}</label>@endforeach
                </fieldset>
                <label class="block"><span class="font-semibold">Catatan (wajib selain disetujui)</span><textarea name="catatan" rows="3" maxlength="1000" class="mt-1 w-full rounded-lg border-2 border-gray-500 p-2"></textarea></label>
                <button class="btn-primary">Simpan keputusan</button>
            </form>
        </section>
    @endif

    @if ($mui && $usulan->status === $S::DivalidasiKesra)
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-mui">
            <h2 id="judul-mui" class="font-display text-lg font-bold text-brand-900">Persetujuan MUI Kabupaten</h2>
            <form method="post" action="{{ route('app.verifikasi-kabupaten.mui', $usulan->ulid) }}" class="mt-3 space-y-3">
                @csrf
                <fieldset><legend class="sr-only">Keputusan</legend>
                    <label class="mr-4 inline-flex min-h-11 items-center gap-2"><input type="radio" name="keputusan" value="disetujui" required> Menyetujui</label>
                    <label class="mr-4 inline-flex min-h-11 items-center gap-2"><input type="radio" name="keputusan" value="mengembalikan"> Mengembalikan untuk revisi</label>
                </fieldset>
                <label class="block"><span class="font-semibold">Catatan (wajib bila dikembalikan)</span><textarea name="catatan" rows="3" maxlength="1000" class="mt-1 w-full rounded-lg border-2 border-gray-500 p-2"></textarea></label>
                <button class="btn-primary">Simpan</button>
            </form>
        </section>
    @endif

    @if (! $mui && in_array($usulan->status, [$S::DirekomendasikanKecamatan, $S::DivalidasiKesra, $S::DisetujuiMuiKabupaten], true))
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-klar">
            <h2 id="judul-klar" class="font-display text-lg font-bold text-brand-900">Klarifikasi ke kecamatan</h2>
            <p class="mt-1 text-muted">Hanya dalam masa klarifikasi. Rekap kecamatan dibuka kembali.</p>
            <form method="post" action="{{ route('app.verifikasi-kabupaten.klarifikasi', $usulan->ulid) }}" class="mt-3 space-y-3">
                @csrf
                <label class="block"><span class="font-semibold">Catatan klarifikasi</span><textarea name="catatan" rows="3" maxlength="1000" required class="mt-1 w-full rounded-lg border-2 border-gray-500 p-2"></textarea></label>
                <button class="btn-outline" onclick="return confirm('Kirim klarifikasi ke kecamatan?')">Kirim klarifikasi</button>
            </form>
        </section>
    @endif
</div>
@endsection
