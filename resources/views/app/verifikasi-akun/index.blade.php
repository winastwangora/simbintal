@extends('app.layouts.app')

@section('title', 'Verifikasi akun pemohon | SIMBINTAL')

@section('content')
<x-status-sesi />
<nav aria-label="Remah roti" class="mb-2 text-sm"><a href="{{ route('app.beranda') }}" class="inline-flex min-h-11 items-center text-muted hover:text-brand-800 hover:underline">Beranda</a></nav>
<h1 class="judul-bagian">Verifikasi akun pemohon</h1>
<p class="mt-1 text-muted">Akun pemohon yang berdomisili di desa/kelurahan Anda.</p>

<nav aria-label="Saring menurut status" class="mt-6 flex flex-wrap gap-2">
    @foreach ($pilihan as $s)
        <a href="{{ route('app.verifikasi-akun', ['status' => $s->value]) }}" @if ($s->value === $status) aria-current="true" @endif
           class="inline-flex min-h-11 items-center rounded-full border-2 px-4 text-[0.95rem] font-semibold {{ $s->value === $status ? 'border-brand-700 bg-brand-700 text-white' : 'border-gray-500 bg-white text-ink hover:bg-brand-50' }}">{{ $s->label() }}</a>
    @endforeach
</nav>

@if ($daftar->isEmpty())
    <p class="kartu mt-6 p-8 text-center text-muted" role="status">Tidak ada akun dengan status ini.</p>
@else
    <ul class="mt-6 space-y-3">
        @foreach ($daftar as $p)
            <li>
                <article class="kartu-interaktif relative flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold"><a href="{{ route('app.verifikasi-akun.tampil', $p->ulid) }}" class="after:absolute after:inset-0 hover:text-brand-700">{{ $p->pengguna->name }}</a></h2>
                        <p class="text-sm text-muted">{{ $p->desaKelurahan->nama }} &middot; {{ $p->program->label() }} &middot; NIK {{ $p->nikTersamar() }}</p>
                        <p class="text-sm text-muted">Mendaftar <time datetime="{{ $p->created_at?->toIso8601String() }}">{{ $p->created_at?->translatedFormat('j F Y H:i') }}</time></p>
                    </div>
                    <span class="rounded-full bg-aksen-100 px-3 py-1 text-sm font-semibold text-brand-900">{{ $p->pengguna->status->label() }}</span>
                </article>
            </li>
        @endforeach
    </ul>
    <div class="mt-6">{{ $daftar->links() }}</div>
@endif
@endsection
