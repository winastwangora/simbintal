@extends('public.layouts.app')

@section('title', 'Akses ditolak | Bagian Kesra Kabupaten Tangerang')

@section('content')
<div class="pola-geometris bg-cream"><div class="container-page py-20 text-center md:py-28">
    <p class="font-display text-7xl font-extrabold text-brand-700">403</p>
    <h1 class="judul-bagian mt-4">Akses ditolak</h1>
    <p class="mt-2 text-muted">Anda tidak memiliki izin untuk membuka halaman ini.</p>
    <a href="{{ url('/') }}" class="btn-primary mt-8">Kembali ke beranda</a>
</div></div>
@endsection
