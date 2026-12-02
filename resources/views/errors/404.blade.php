@extends('public.layouts.app')

@section('title', 'Halaman tidak ditemukan | Bagian Kesra Kabupaten Tangerang')

@section('content')
<div class="pola-geometris bg-cream"><div class="container-page py-20 text-center md:py-28">
    <p class="font-display text-7xl font-extrabold text-brand-700">404</p>
    <h1 class="judul-bagian mt-4">Halaman tidak ditemukan</h1>
    <p class="mt-2 text-muted">Alamat yang Anda buka tidak tersedia atau sudah dipindahkan.</p>
    <a href="{{ url('/') }}" class="btn-primary mt-8">Kembali ke beranda</a>
</div></div>
@endsection
