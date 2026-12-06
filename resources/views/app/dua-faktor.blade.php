@extends('app.layouts.app')

@section('title', 'Aktifkan verifikasi dua langkah | SIMBINTAL')

@section('content')
<div class="mx-auto max-w-2xl">
    <x-app.kepala ikon="device-phone-mobile">
        <x-slot:judul>Aktifkan verifikasi dua langkah</x-slot:judul>
        <x-slot:sub>Peran Anda wajib memakai verifikasi dua langkah. Selama belum aktif, hanya halaman ini yang dapat dibuka.</x-slot:sub>
    </x-app.kepala>

    <ol class="mt-6 space-y-6">
        <li class="panel p-5 sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">1. Pindai kode QR</h2>
            <p class="mt-1 text-sm text-muted">Gunakan aplikasi autentikator (Google Authenticator, Microsoft Authenticator, Aegis, dan sejenisnya).</p>
            <img src="{{ $qr }}" alt="Kode QR untuk aplikasi autentikator" width="192" height="192" class="mx-auto mt-4 size-48 rounded-lg bg-white p-2 ring-1 ring-brand-100">
            <details class="mt-4">
                <summary class="min-h-11 cursor-pointer py-2 font-semibold text-brand-700">Tidak bisa memindai? Masukkan kunci secara manual</summary>
                <p class="mt-2 rounded-lg bg-cream p-3 font-mono text-base break-all">{{ $rahasia }}</p>
            </details>
        </li>
        <li class="panel p-5 sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">2. Masukkan kode 6 digit</h2>
            <x-ringkasan-galat />
            <form method="post" action="{{ route('app.dua-faktor.simpan') }}" class="mt-3 space-y-4" novalidate>
                @csrf
                <x-isian name="kode" label="Kode dari aplikasi" autocomplete="one-time-code" inputmode="numeric" maxlength="7" />
                <button class="btn-primary w-full">Aktifkan</button>
            </form>
        </li>
    </ol>
</div>
@endsection
