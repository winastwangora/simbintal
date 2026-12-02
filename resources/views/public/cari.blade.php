@extends('public.layouts.app')

@section('title', 'Pencarian | Bagian Kesra Kabupaten Tangerang')

@section('content')
<div class="container-page py-12">
    <h1 class="mb-4 text-3xl font-bold text-brand-900">Pencarian</h1>
    <form method="get" action="{{ route('cari') }}" class="mb-8 flex gap-2" role="search">
        <label for="q" class="sr-only">Kata kunci</label>
        <input id="q" name="q" value="{{ $q }}" minlength="3" class="min-h-11 min-w-0 flex-1 rounded-lg border border-gray-300 px-3" placeholder="Cari berita, program, atau layanan">
        <button class="btn-primary">Cari</button>
    </form>
    @if ($hasil === null)
        <p class="text-muted">Masukkan minimal 3 karakter.</p>
    @else
        @forelse ($hasil as $k)
            <article class="border-b border-gray-200 py-4">
                <h2 class="text-lg font-semibold"><a class="text-brand-700 hover:underline" href="{{ $k->tipe->value === 'halaman' ? url('/'.$k->slug) : url('/'.($k->tipe->value === 'dokumen' ? 'unduhan' : (in_array($k->tipe->value, ['agenda', 'galeri']) ? $k->tipe->value : 'berita')).'/'.$k->slug) }}">{{ $k->judul }}</a></h2>
                @if ($k->ringkasan)<p class="text-muted">{{ $k->ringkasan }}</p>@endif
            </article>
        @empty
            <p class="text-muted">Tidak ada hasil untuk "{{ $q }}".</p>
        @endforelse
        <div class="mt-6">{{ $hasil->links() }}</div>
    @endif
</div>
@endsection
