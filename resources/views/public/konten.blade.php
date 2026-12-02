@extends('public.layouts.app')

@section('title', $konten->judul.' | Bagian Kesra Kabupaten Tangerang')
@section('description', $konten->ringkasan ?: \Illuminate\Support\Str::limit(strip_tags((string) $konten->isi), 150))

@section('content')
<article class="container-page max-w-3xl py-12">
    <h1 class="mb-2 text-3xl font-bold text-brand-900">{{ $konten->judul }}</h1>
    @if ($konten->terbit_pada)<p class="mb-6 text-sm text-muted">{{ $konten->terbit_pada->translatedFormat('j F Y') }}</p>@endif
    <div class="space-y-4 leading-relaxed [&_a]:text-brand-700 [&_a]:underline [&_h2]:text-2xl [&_h2]:font-bold [&_h3]:text-xl [&_h3]:font-semibold [&_li]:ml-5 [&_ol]:list-decimal [&_ul]:list-disc [&_img]:max-w-full">
        {!! $konten->isi !!}
    </div>
</article>
@endsection
