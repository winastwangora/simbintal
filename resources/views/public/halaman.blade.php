@extends('public.layouts.app')

@section('title', $judul.' | Bagian Kesra Kabupaten Tangerang')

@section('content')
<div class="container-page py-12">
    <h1 class="mb-4 text-3xl font-bold text-brand-900">{{ $judul }}</h1>
    <p class="text-muted">{{ $ringkas }}</p>
</div>
@endsection
