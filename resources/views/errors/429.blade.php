@extends('public.layouts.app')

@section('title', 'Terlalu banyak permintaan | Bagian Kesra Kabupaten Tangerang')

@section('content')
<div class="container-page py-20 text-center">
    <p class="text-6xl font-bold text-brand-700">429</p>
    <h1 class="mt-4 text-2xl font-bold text-brand-900">Terlalu banyak permintaan</h1>
    <p class="mt-2 text-muted">Mohon tunggu sebentar sebelum mencoba lagi.</p>
    <a href="{{ url('/') }}" class="btn-primary mt-8">Kembali ke beranda</a>
</div>
@endsection
