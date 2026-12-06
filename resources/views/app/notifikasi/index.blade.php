@extends('app.layouts.app')

@section('title', 'Pemberitahuan | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala judul="Pemberitahuan" ikon="bell" :jejak="[['Pemberitahuan', null]]" sub="Perubahan status dan tindakan yang menunggu Anda.">
    <x-slot:aksi>
        <form method="post" action="{{ route('app.notifikasi.baca-semua') }}">@csrf<button class="btn-outline min-h-11 px-4 py-2 text-[0.95rem]"><x-heroicon-o-check class="size-5" aria-hidden="true" />Tandai semua terbaca</button></form>
    </x-slot:aksi>
</x-app.kepala>

@if ($daftar->isEmpty())
    <x-app.kosong ikon="bell-slash" judul="Belum ada pemberitahuan">Pemberitahuan baru akan tampil di sini.</x-app.kosong>
@else
    <ul class="panel divide-y divide-brand-100">
        @foreach ($daftar as $n)
            <li class="{{ $n->read_at ? '' : 'bg-brand-50/70' }}">
                <form method="post" action="{{ route('app.notifikasi.baca', $n->id) }}">
                    @csrf
                    <button class="flex w-full items-start gap-4 px-5 py-4 text-left transition-colors hover:bg-brand-50 sm:px-6">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full {{ $n->read_at ? 'bg-gray-100 text-gray-700' : 'bg-brand-700 text-white' }}" aria-hidden="true"><x-heroicon-o-bell-alert class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2 font-semibold text-brand-900">{{ $n->data['judul'] ?? 'Pemberitahuan' }}@unless ($n->read_at)<span class="lencana lencana-merek">baru</span>@endunless</span>
                            <span class="mt-0.5 block text-ink">{{ $n->data['isi'] ?? '' }}</span>
                            <span class="mt-1 block text-sm text-muted"><time datetime="{{ $n->created_at?->toIso8601String() }}">{{ $n->created_at?->translatedFormat('j F Y H:i') }}</time></span>
                        </span>
                        <x-heroicon-m-chevron-right class="mt-2 size-5 shrink-0 text-brand-300" aria-hidden="true" />
                    </button>
                </form>
            </li>
        @endforeach
    </ul>
@endif
<div class="mt-6">{{ $daftar->links() }}</div>
@endsection
