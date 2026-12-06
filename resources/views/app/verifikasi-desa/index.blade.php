@extends('app.layouts.app')

@section('title', 'Verifikasi desa/kelurahan | SIMBINTAL')

@section('content')
<x-status-sesi />
<nav aria-label="Remah roti" class="mb-2 text-sm"><a href="{{ route('app.beranda') }}" class="inline-flex min-h-11 items-center text-muted hover:text-brand-800 hover:underline">Beranda</a></nav>
<h1 class="judul-bagian">Verifikasi desa/kelurahan</h1>
<p class="mt-1 text-muted">Usulan yang masuk ke desa/kelurahan Anda{{ $tahun ? ' pada tahun anggaran '.$tahun->tahun : '' }}.</p>

<section class="mt-6 grid gap-4 sm:grid-cols-2" aria-label="Kuota per program">
    @foreach ($ringkasan as $r)
        <article class="kartu p-5">
            <h2 class="font-display text-lg font-bold text-brand-900">{{ $r['program']->label() }}</h2>
            <p class="mt-1 text-2xl font-bold" aria-label="Terpilih dari kuota">{{ $r['kuota']?->terpilih ?? 0 }} / {{ $r['kuota'] === null ? 'belum ditetapkan' : ($r['kuota']->jumlah ?? 'tanpa batas') }}</p>
            <p class="text-sm text-muted">@if ($r['surat']?->diajukan_pada) Sudah diajukan ke kecamatan. @else Belum diajukan. @endif</p>
            <a href="{{ route('app.verifikasi-desa.surat', $r['program']->value) }}" class="btn-outline mt-3 inline-flex">Surat pengantar dan pengajuan</a>
        </article>
    @endforeach
</section>

<nav aria-label="Saring menurut status" class="mt-6 flex flex-wrap gap-2">
    <a href="{{ route('app.verifikasi-desa') }}" @if (! $status) aria-current="true" @endif class="inline-flex min-h-11 items-center rounded-full border-2 px-4 text-[0.95rem] font-semibold {{ ! $status ? 'border-brand-700 bg-brand-700 text-white' : 'border-gray-500 bg-white text-ink hover:bg-brand-50' }}">Semua</a>
    @foreach ($statusOpsi as $s)
        <a href="{{ route('app.verifikasi-desa', ['status' => $s->value]) }}" @if ($status === $s) aria-current="true" @endif class="inline-flex min-h-11 items-center rounded-full border-2 px-4 text-[0.95rem] font-semibold {{ $status === $s ? 'border-brand-700 bg-brand-700 text-white' : 'border-gray-500 bg-white text-ink hover:bg-brand-50' }}">{{ $s->label() }}</a>
    @endforeach
</nav>

@if ($daftar->isEmpty())
    <p class="kartu mt-6 p-8 text-center text-muted" role="status">Belum ada usulan.</p>
@else
    <ul class="mt-6 space-y-3">
        @foreach ($daftar as $u)
            <li>
                <article class="kartu-interaktif relative flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold"><a href="{{ route('app.verifikasi-desa.tampil', $u->ulid) }}" class="after:absolute after:inset-0 hover:text-brand-700">{{ $u->pemohon->pengguna->name }}</a></h2>
                        <p class="text-sm text-muted">{{ $u->program->label() }} &middot; NIK {{ $u->pemohon->nikTersamar() }}</p>
                    </div>
                    <span class="flex flex-wrap items-center gap-2">
                        @if ($u->terpilih_desa)<span class="rounded-full border-2 border-brand-600 px-3 py-1 text-sm font-semibold text-brand-900">Terpilih</span>@endif
                        <span class="rounded-full bg-aksen-100 px-3 py-1 text-sm font-semibold text-brand-900">{{ $u->status->label() }}</span>
                    </span>
                </article>
            </li>
        @endforeach
    </ul>
    <div class="mt-6">{{ $daftar->links() }}</div>
@endif
@endsection
