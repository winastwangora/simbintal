@extends('public.layouts.app')

@section('title', 'Pencarian | Bagian Kesra Kabupaten Tangerang')

@section('content')
@include('public.partials.kepala-halaman', ['judul' => 'Pencarian', 'jejak' => [['Pencarian', null]]])
<div class="container-page py-10">
    <form method="get" action="{{ route('cari') }}" class="kartu flex flex-col gap-2 p-3 sm:flex-row" role="search">
        <label for="q" class="sr-only">Kata kunci</label>
        <div class="relative min-w-0 flex-1">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted" aria-hidden="true" />
            <input id="q" name="q" type="search" value="{{ $q }}" minlength="3" class="min-h-12 w-full min-w-0 rounded-xl border border-brand-100 bg-white pr-3 pl-10 text-base focus:border-brand-600" placeholder="Cari berita, program, atau layanan" aria-describedby="petunjuk-cari">
        </div>
        <button class="btn-primary">Cari</button>
    </form>
    <p id="petunjuk-cari" class="mt-2 text-sm text-muted">Masukkan minimal 3 karakter.</p>

    @if ($hasil !== null)
        <h2 class="sr-only">Hasil pencarian</h2>
        @forelse ($hasil as $k)
            @if ($loop->first)<ul class="mt-6 space-y-3">@endif
            <li>
                <article class="kartu-interaktif group relative flex flex-col gap-4 overflow-hidden p-4 sm:flex-row sm:items-center">
                    <x-konten.gambar-kartu :konten="$k" sizes="(min-width: 640px) 192px, 100vw" class="w-full flex-none rounded-xl sm:w-48" />
                    <div class="min-w-0">
                    <h3 class="text-lg font-semibold"><a class="after:absolute after:inset-0 hover:text-brand-700" href="{{ $k->tipe->value === 'halaman' ? url('/'.$k->slug) : url('/'.($k->tipe->value === 'dokumen' ? 'unduhan' : (in_array($k->tipe->value, ['agenda', 'galeri']) ? $k->tipe->value : 'berita')).'/'.$k->slug) }}">{{ $k->judul }}</a></h3>
                    @if ($k->ringkasan)<p class="mt-1 line-clamp-2 text-muted">{{ $k->ringkasan }}</p>@endif
                    </div>
                </article>
            </li>
            @if ($loop->last)</ul>@endif
        @empty
            <p class="kartu mt-6 p-8 text-center text-muted" role="status">Tidak ada hasil untuk "{{ $q }}".</p>
        @endforelse
        <div class="mt-6">{{ $hasil->links() }}</div>
    @endif
</div>
@endsection
