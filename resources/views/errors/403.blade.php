@extends('public.layouts.app')

@section('title', 'Akses ditolak | Bagian Kesra Kabupaten Tangerang')

@section('content')
<div class="container-page py-20 text-center">
    <p class="text-6xl font-bold text-brand-700">403</p>
    <h1 class="mt-4 text-2xl font-bold text-brand-900">Akses ditolak</h1>
    <p class="mt-2 text-muted">Anda tidak memiliki izin untuk membuka halaman ini.</p>
    <a href="{{ url('/') }}" class="btn-primary mt-8">Kembali ke beranda</a>
</div>
@endsection
