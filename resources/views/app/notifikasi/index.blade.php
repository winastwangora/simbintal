@extends('app.layouts.app')

@section('title', 'Pemberitahuan | SIMBINTAL')

@section('content')
<x-status-sesi />
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="judul-bagian">Pemberitahuan</h1>
    <form method="post" action="{{ route('app.notifikasi.baca-semua') }}">@csrf<button class="btn-outline">Tandai semua terbaca</button></form>
</div>
<ul class="mt-6 space-y-3">
    @forelse ($daftar as $n)
        <li class="kartu p-4 {{ $n->read_at ? '' : 'border-l-4 border-brand-700' }}">
            <form method="post" action="{{ route('app.notifikasi.baca', $n->id) }}">
                @csrf
                <button class="w-full text-left">
                    <span class="block font-semibold text-brand-900">{{ $n->data['judul'] ?? 'Pemberitahuan' }}@unless ($n->read_at) <span class="text-sm font-normal text-muted">(baru)</span>@endunless</span>
                    <span class="block text-muted">{{ $n->data['isi'] ?? '' }}</span>
                    <span class="block text-xs text-muted">{{ $n->created_at?->translatedFormat('j F Y H:i') }}</span>
                </button>
            </form>
        </li>
    @empty
        <li class="text-muted">Belum ada pemberitahuan.</li>
    @endforelse
</ul>
<div class="mt-4">{{ $daftar->links() }}</div>
@endsection
