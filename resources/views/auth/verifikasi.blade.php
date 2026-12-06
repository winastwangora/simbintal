@extends('public.layouts.app')

@section('title', 'Verifikasi kontak | SIMBINTAL')

@section('content')
<x-auth.kartu judul="Verifikasi surel Anda" ikon="envelope-open" langkah="Langkah terakhir pendaftaran">
    <p class="-mt-4 mb-6 text-muted">Kami mengirim kode 6 digit ke <strong class="break-all text-ink">{{ $surel }}</strong>. Kode berlaku 10 menit.</p>
    <x-status-sesi />
    <x-ringkasan-galat />
    <form method="post" action="{{ route('verifikasi.simpan') }}" class="space-y-5" novalidate>
        @csrf
        <x-isian name="kode" label="Kode verifikasi" autocomplete="one-time-code" inputmode="numeric" maxlength="6" petunjuk="Periksa juga folder spam." class="font-mono text-xl tracking-[0.4em]" />
        <button class="btn-primary w-full"><x-heroicon-o-check-badge class="size-5" aria-hidden="true" />Verifikasi</button>
    </form>

    <form method="post" action="{{ route('verifikasi.ulang') }}" class="mt-4">
        @csrf
        <button class="btn-ghost w-full" @if ($tunggu > 0) disabled aria-describedby="info-ulang" @endif><x-heroicon-o-arrow-path class="size-5" aria-hidden="true" />Kirim ulang kode</button>
        @if ($tunggu > 0)<p id="info-ulang" class="petunjuk-isian text-center">Dapat dikirim ulang dalam {{ $tunggu }} detik. Muat ulang halaman setelah itu.</p>@endif
    </form>
</x-auth.kartu>
@endsection
