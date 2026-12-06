@extends('public.layouts.app')

@section('title', $konten->judul.' | Bagian Kesra Kabupaten Tangerang')
@section('description', $konten->ringkasan ?: \Illuminate\Support\Str::limit(strip_tags((string) $konten->isi), 150))

@if ($konten->gambarUtama)
    @section('og_image', $konten->gambarUtama->url(1200))
@endif

@isset($pratinjau)
    @push('head')<meta name="robots" content="noindex, nofollow">@endpush
@endisset

@section('content')
@isset($pratinjau)
<div role="status" class="bg-aksen-400 px-4 py-2 text-center text-sm font-semibold text-brand-900">Pratinjau. Status: {{ $konten->status->label() }}. Belum tentu tampil di website.</div>
@endisset
<article>
    @include('public.partials.kepala-halaman', ['judul' => $konten->judul, 'keterangan' => $konten->ringkasan, 'jejak' => [[$konten->judul, null]]])
    <div class="container-page py-10 md:py-14">
        <div class="mx-auto max-w-3xl">
            @if ($konten->terbit_pada)
                <p class="mb-6 flex items-center gap-2 text-sm text-muted">
                    <x-heroicon-o-calendar class="size-5" aria-hidden="true" />
                    <time datetime="{{ $konten->terbit_pada->toDateString() }}">{{ $konten->terbit_pada->translatedFormat('j F Y') }}</time>
                </p>
            @endif
            @if ($konten->gambarUtama)
                <x-gambar :media="$konten->gambarUtama" :eager="true" sizes="(min-width: 768px) 768px, 100vw" class="mb-8 h-auto w-full rounded-2xl" />
            @endif
            <div class="prosa">
                {!! $konten->isi !!}
            </div>
        </div>
    </div>
</article>
@endsection
