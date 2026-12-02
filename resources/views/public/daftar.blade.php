@extends('public.layouts.app')

@section('title', $judul.' | Bagian Kesra Kabupaten Tangerang')

@section('content')
<div class="container-page py-12">
    <h1 class="mb-6 text-3xl font-bold text-brand-900">{{ $judul }}</h1>
    @forelse ($daftar as $k)
        <article class="border-b border-gray-200 py-5">
            <p class="text-xs text-muted">{{ $k->terbit_pada?->translatedFormat('j F Y') }}</p>
            <h2 class="text-xl font-semibold"><a class="text-brand-700 hover:underline" href="{{ route($bagian.'.detail', $k->slug) }}">{{ $k->judul }}</a></h2>
            @if ($k->ringkasan)<p class="mt-1 text-muted">{{ $k->ringkasan }}</p>@endif
        </article>
    @empty
        <p class="text-muted">Belum ada {{ strtolower($judul) }} yang diterbitkan.</p>
    @endforelse
    <div class="mt-6">{{ $daftar->links() }}</div>
</div>
@endsection
