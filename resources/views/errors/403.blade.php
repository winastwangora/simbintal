@extends('public.layouts.app')

@section('title', 'Akses ditolak | Bagian Kesra Kabupaten Tangerang')

@php
    $pengguna = auth()->user();
    $peran = $pengguna?->getRoleNames()->map(fn ($p) => \App\Modules\Akun\Support\PeranPetugas::LABEL[$p] ?? null)->filter()->implode(', ');
@endphp

@section('content')
<div class="pola-geometris bg-cream"><div class="container-page py-20 text-center md:py-28">
    <p class="font-display text-7xl font-extrabold text-brand-700">403</p>
    <h1 class="judul-bagian mt-4">Akses ditolak</h1>
    <p class="mt-2 text-muted">Anda tidak memiliki izin untuk membuka halaman ini.</p>
    @if ($pengguna)
        <section class="panel mx-auto mt-8 max-w-xl text-left" aria-labelledby="judul-akses">
            <div class="panel-isi">
                <h2 id="judul-akses" class="font-display text-lg font-semibold text-brand-900">Cara meminta akses</h2>
                @if ($pengguna->hasRole('pemohon'))
                    <p class="mt-2">Halaman ini hanya untuk petugas. Untuk pertanyaan tentang akun atau usulan Anda, hubungi operator desa/kelurahan tempat Anda terdaftar.</p>
                @else
                    <p class="mt-2">Hak akses diatur oleh Pengelola Akun di Bagian Kesra. Sampaikan nama, alamat surel akun, dan halaman yang perlu dibuka.</p>
                    @if ($peran !== '')
                        <p class="mt-2 text-muted">Peran Anda saat ini: {{ $peran }}.</p>
                    @endif
                @endif
            </div>
        </section>
    @endif
    <a href="{{ url('/') }}" class="btn-primary mt-8">Kembali ke beranda</a>
</div></div>
@endsection
