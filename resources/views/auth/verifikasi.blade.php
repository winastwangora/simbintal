@extends('public.layouts.app')

@section('title', 'Verifikasi kontak | SIMBINTAL')

@section('content')
<div class="pola-geometris bg-cream py-12 md:py-16">
    <div class="container-page max-w-md">
        <div class="kotak-formulir">
            <h1 class="judul-bagian">Verifikasi surel Anda</h1>
            <p class="mt-2 text-muted">Kami mengirim kode 6 digit ke <strong class="text-ink">{{ $surel }}</strong>. Kode berlaku 10 menit.</p>
            <div class="mt-6">
                <x-status-sesi />
                <x-ringkasan-galat />
                <form method="post" action="{{ route('verifikasi.simpan') }}" class="space-y-5" novalidate>
                    @csrf
                    <x-isian name="kode" label="Kode verifikasi" autocomplete="one-time-code" inputmode="numeric" maxlength="6" petunjuk="Periksa juga folder spam." />
                    <button class="btn-primary w-full">Verifikasi</button>
                </form>

                <form method="post" action="{{ route('verifikasi.ulang') }}" class="mt-4">
                    @csrf
                    <button class="btn-ghost w-full" @if ($tunggu > 0) disabled aria-describedby="info-ulang" @endif>Kirim ulang kode</button>
                    @if ($tunggu > 0)<p id="info-ulang" class="petunjuk-isian text-center">Dapat dikirim ulang dalam {{ $tunggu }} detik. Muat ulang halaman setelah itu.</p>@endif
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
