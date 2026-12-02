@extends('public.layouts.app')

@section('title', 'Sesi berakhir | Bagian Kesra Kabupaten Tangerang')

@section('content')
<div class="container-page py-20 text-center">
    <p class="text-6xl font-bold text-brand-700">419</p>
    <h1 class="mt-4 text-2xl font-bold text-brand-900">Sesi berakhir</h1>
    <p class="mt-2 text-muted">Sesi Anda telah berakhir. Muat ulang halaman lalu coba lagi.</p>
    <a href="{{ url('/') }}" class="btn-primary mt-8">Kembali ke beranda</a>
</div>
@endsection
