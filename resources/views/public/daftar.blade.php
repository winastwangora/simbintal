@extends('public.layouts.app')

@section('title', $judul.' | Bagian Kesra Kabupaten Tangerang')

@section('content')
@include('public.partials.kepala-halaman', ['judul' => $judul, 'jejak' => [[$judul, null]]])
<div class="container-page py-12">
    @if ($daftar->isEmpty())
        <p class="kartu p-8 text-center text-muted">Belum ada {{ strtolower($judul) }} yang diterbitkan.</p>
    @else
        <ul class="space-y-4">
            @foreach ($daftar as $k)
                <li>
                    <article class="kartu-interaktif relative flex flex-col gap-5 overflow-hidden p-4 sm:flex-row sm:items-center sm:p-5">
                        @if ($k->gambarUtama)
                            <x-gambar :media="$k->gambarUtama" sizes="(min-width: 640px) 224px, 100vw" class="aspect-[16/9] w-full flex-none rounded-xl object-cover sm:w-56" />
                        @endif
                        <div class="min-w-0">
                            <p class="text-sm text-muted"><time datetime="{{ $k->terbit_pada?->toDateString() }}">{{ $k->terbit_pada?->translatedFormat('j F Y') }}</time></p>
                            <h2 class="mt-1 text-xl font-bold leading-snug">
                                <a class="after:absolute after:inset-0 hover:text-brand-700" href="{{ route($bagian.'.detail', $k->slug) }}">{{ $k->judul }}</a>
                            </h2>
                            @if ($k->ringkasan)<p class="mt-2 line-clamp-2 text-muted">{{ $k->ringkasan }}</p>@endif
                        </div>
                    </article>
                </li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $daftar->links() }}</div>
    @endif
</div>
@endsection
