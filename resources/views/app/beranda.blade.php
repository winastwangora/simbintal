@extends('app.layouts.app')

@section('title', 'Beranda | SIMBINTAL')

@php
    $label = [
        'pemohon' => 'Pemohon', 'operator_desa' => 'Operator Desa/Kelurahan', 'kasi_kecamatan' => 'Kasi PMD Kecamatan', 'camat' => 'Camat',
        'mui_kecamatan' => 'Ketua MUI Kecamatan', 'admin_kesra' => 'Admin Kesra / Tim Verifikator', 'mui_kabupaten' => 'MUI Kabupaten', 'pimpinan' => 'Pimpinan',
    ][$peran] ?? $peran;
@endphp

@section('content')
<x-status-sesi />

@if (session('kode_pemulihan'))
    <section aria-labelledby="judul-pemulihan" class="mb-8 rounded-2xl border-2 border-aksen-500 bg-aksen-100 p-6">
        <h2 id="judul-pemulihan" class="font-display text-xl font-bold text-brand-900">Simpan kode pemulihan Anda</h2>
        <p class="mt-1 text-ink">Kode ini dipakai bila Anda kehilangan akses ke aplikasi autentikator. <strong>Hanya tampil sekali.</strong> Setiap kode hanya berlaku satu kali.</p>
        <ul class="mt-4 grid gap-2 font-mono text-lg sm:grid-cols-2">
            @foreach (session('kode_pemulihan') as $kode)<li class="rounded-lg bg-white px-3 py-2">{{ $kode }}</li>@endforeach
        </ul>
    </section>
@endif

<h1 class="judul-bagian">Selamat datang, {{ $user->name }}</h1>
<p class="mt-1 text-muted">Masuk sebagai {{ $label }}.</p>

@if ($peran === 'pemohon')
    <div class="mt-6 space-y-4">
        @if ($user->status === \App\Modules\Akun\Enums\StatusAkun::MenungguVerifikasi)
            <div role="status" class="flex items-start gap-3 rounded-xl border-2 border-aksen-500 bg-aksen-100 p-4">
                <x-heroicon-s-clock class="mt-0.5 size-6 shrink-0 text-aksen-600" aria-hidden="true" />
                <div><p class="font-semibold text-brand-900">Akun menunggu verifikasi desa/kelurahan</p><p class="text-sm text-ink">Operator desa/kelurahan Anda akan memeriksa data dan foto KTP-el. Anda dapat menyiapkan draf usulan, tetapi belum dapat mengirimnya.</p></div>
            </div>
        @elseif ($user->status === \App\Modules\Akun\Enums\StatusAkun::PerluPerbaikan)
            <div role="alert" class="flex items-start gap-3 rounded-xl border-2 border-red-700 bg-red-50 p-4">
                <x-heroicon-s-exclamation-triangle class="mt-0.5 size-6 shrink-0 text-red-800" aria-hidden="true" />
                <div><p class="font-semibold text-red-900">Akun perlu diperbaiki</p><p class="text-sm text-red-900">Periksa catatan operator desa/kelurahan, lalu perbarui data Anda.</p><a href="{{ route('app.akun.perbaiki') }}" class="btn-primary mt-3">Perbaiki akun</a></div>
            </div>
        @elseif ($user->status === \App\Modules\Akun\Enums\StatusAkun::Terverifikasi)
            <div role="status" class="flex items-start gap-3 rounded-xl border-2 border-brand-600 bg-brand-50 p-4">
                <x-heroicon-s-check-badge class="mt-0.5 size-6 shrink-0 text-brand-700" aria-hidden="true" />
                <p class="font-semibold text-brand-900">Akun terverifikasi. Anda dapat mengajukan usulan saat pendaftaran dibuka.</p>
            </div>
        @endif
        @can('buat-usulan')
            <a href="{{ route('app.usulan') }}" class="kartu-interaktif flex items-center gap-4 p-5">
                <span class="ikon-bulat"><x-heroicon-o-document-text class="size-6" aria-hidden="true" /></span>
                <span><span class="block font-display text-lg font-bold text-brand-900">Usulan saya</span><span class="text-sm text-muted">Isi data, unggah berkas, kirim, dan pantau status</span></span>
            </a>
        @endcan
    </div>
@else
    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        @can('verifikasi-akun-pemohon')
            <a href="{{ route('app.verifikasi-akun') }}" class="kartu-interaktif flex items-center gap-4 p-5">
                <span class="ikon-bulat"><x-heroicon-o-identification class="size-6" aria-hidden="true" /></span>
                <span><span class="block font-display text-lg font-bold text-brand-900">Verifikasi akun pemohon</span><span class="text-sm text-muted">{{ $menunggu }} akun menunggu pemeriksaan</span></span>
            </a>
        @endcan
        @can('verifikasi-desa')
            <a href="{{ route('app.verifikasi-desa') }}" class="kartu-interaktif flex items-center gap-4 p-5">
                <span class="ikon-bulat"><x-heroicon-o-clipboard-document-check class="size-6" aria-hidden="true" /></span>
                <span><span class="block font-display text-lg font-bold text-brand-900">Verifikasi usulan</span><span class="text-sm text-muted">Pilih sesuai kuota, surat pengantar, ajukan</span></span>
            </a>
        @endcan
        @if ($user->hasAnyRole(['kasi_kecamatan', 'camat', 'mui_kecamatan']))
            <a href="{{ route('app.verifikasi-kecamatan') }}" class="kartu-interaktif flex items-center gap-4 p-5">
                <span class="ikon-bulat"><x-heroicon-o-clipboard-document-check class="size-6" aria-hidden="true" /></span>
                <span><span class="block font-display text-lg font-bold text-brand-900">Verifikasi kecamatan</span><span class="text-sm text-muted">Verifikasi, rekomendasi, rekap dan Berita Acara</span></span>
            </a>
        @endif
        @if ($user->hasAnyRole(['admin_kesra', 'mui_kabupaten']))
            <a href="{{ route('app.verifikasi-kabupaten') }}" class="kartu-interaktif flex items-center gap-4 p-5">
                <span class="ikon-bulat"><x-heroicon-o-clipboard-document-check class="size-6" aria-hidden="true" /></span>
                <span><span class="block font-display text-lg font-bold text-brand-900">Validasi kabupaten</span><span class="text-sm text-muted">Validasi, persetujuan MUI, daftar nominatif</span></span>
            </a>
        @endif
        @can('lihat-laporan')
            <a href="{{ route('app.laporan') }}" class="kartu-interaktif flex items-center gap-4 p-5">
                <span class="ikon-bulat"><x-heroicon-o-chart-bar class="size-6" aria-hidden="true" /></span>
                <span><span class="block font-display text-lg font-bold text-brand-900">Laporan</span><span class="text-sm text-muted">Rekap usulan dan ekspor</span></span>
            </a>
        @endcan
        @can('lihat-dasbor-pimpinan')
            <a href="{{ route('app.dasbor') }}" class="kartu-interaktif flex items-center gap-4 p-5">
                <span class="ikon-bulat"><x-heroicon-o-presentation-chart-line class="size-6" aria-hidden="true" /></span>
                <span><span class="block font-display text-lg font-bold text-brand-900">Dasbor pimpinan</span><span class="text-sm text-muted">Ringkasan seluruh kabupaten</span></span>
            </a>
        @endcan
        @if ($user->hasRole('admin_kesra'))
            <a href="{{ url('/admin') }}" class="kartu-interaktif flex items-center gap-4 p-5">
                <span class="ikon-bulat"><x-heroicon-o-cog-6-tooth class="size-6" aria-hidden="true" /></span>
                <span><span class="block font-display text-lg font-bold text-brand-900">Panel administrasi</span><span class="text-sm text-muted">Konten, master data, akun, pengaturan</span></span>
            </a>
        @endif
        <p class="kartu p-6 text-muted">Menu kerja untuk peran ini akan tersedia pada rilis berikutnya.</p>
    </div>
@endif
@endsection
