@extends('app.layouts.app')

@section('title', 'Detail usulan | SIMBINTAL')

@section('content')
<x-status-sesi />
<nav aria-label="Remah roti" class="mb-2 text-sm"><a href="{{ route('app.verifikasi-desa') }}" class="inline-flex min-h-11 items-center text-muted hover:text-brand-800 hover:underline">Verifikasi desa/kelurahan</a></nav>
<h1 class="judul-bagian">{{ $pemohon->pengguna->name }}</h1>
<p class="mt-1 text-muted">{{ $usulan->program->label() }} &middot; {{ $usulan->status->label() }}@if ($usulan->terpilih_desa) &middot; <strong>Terpilih</strong>@endif</p>

<div class="mt-6 space-y-6">
    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-data">
        <h2 id="judul-data" class="font-display text-lg font-bold text-brand-900">Data pemohon</h2>
        <dl class="mt-3 grid gap-2 sm:grid-cols-2">
            <div><dt class="text-sm text-muted">NIK</dt><dd class="font-semibold">{{ $pemohon->nik }}</dd></div>
            @foreach ($usulan->data_program ?? [] as $k => $v)
                <div><dt class="text-sm text-muted">{{ str_replace('_', ' ', $k) }}</dt><dd class="font-semibold">{{ $v }}</dd></div>
            @endforeach
        </dl>
        @if ($urlKtp)<p class="mt-3"><a href="{{ $urlKtp }}" target="_blank" rel="noopener" class="underline">Lihat KTP-el</a></p>@endif
    </section>

    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-berkas">
        <h2 id="judul-berkas" class="font-display text-lg font-bold text-brand-900">Berkas</h2>
        <ul class="mt-3 space-y-1">
            @foreach ($usulan->berkas as $b)
                <li><a href="{{ $urlBerkas[$b->jenis->value] }}" target="_blank" rel="noopener" class="underline">{{ $b->jenis->label() }}</a></li>
            @endforeach
        </ul>
    </section>

    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-validasi">
        <h2 id="judul-validasi" class="font-display text-lg font-bold text-brand-900">Hasil validasi</h2>
        @if ($validasi->isEmpty())
            <p class="mt-2 text-muted">Belum ada hasil validasi.</p>
        @else
            <ul class="mt-3 space-y-2">
                @foreach ($validasi as $h)
                    <li class="flex items-start gap-2 text-sm">
                        <span class="shrink-0 rounded-full border-2 px-2 py-0.5 font-semibold {{ $h->hasil->value === 'diblokir' ? 'border-red-700 text-red-800' : ($h->hasil->value === 'lolos' ? 'border-brand-600 text-brand-900' : 'border-aksen-500 text-ink') }}">{{ $h->hasil->label() }}</span>
                        <span>{{ $h->pesan }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($usulan->status === \App\Modules\Usulan\Enums\StatusUsulan::Dikirim)
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-pilih">
            <h2 id="judul-pilih" class="font-display text-lg font-bold text-brand-900">Pemilihan kuota</h2>
            <p class="mt-1 text-muted">Terpilih {{ $kuota?->terpilih ?? 0 }} dari {{ $kuota === null ? 'kuota belum ditetapkan' : ($kuota->jumlah ?? 'tanpa batas') }}.</p>
            @if ($bisaUbah)
                <form method="post" action="{{ route($usulan->terpilih_desa ? 'app.verifikasi-desa.batal' : 'app.verifikasi-desa.pilih', $usulan->ulid) }}" class="mt-4">
                    @csrf
                    <button class="{{ $usulan->terpilih_desa ? 'btn-outline' : 'btn-primary' }}">{{ $usulan->terpilih_desa ? 'Batalkan pilihan' : 'Pilih usulan ini' }}</button>
                </form>
            @else
                <p class="mt-2 text-muted">Pemilihan tidak dapat diubah saat ini (di luar jadwal atau sudah diajukan).</p>
            @endif
        </section>
    @endif
</div>
@endsection
