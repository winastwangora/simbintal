@extends('public.layouts.app')

@section('title', 'Masuk | SIMBINTAL')

@section('content')
<div class="pola-geometris bg-cream py-12 md:py-16">
    <div class="container-page max-w-md">
        <div class="kotak-formulir">
            <h1 class="judul-bagian">Masuk ke SIMBINTAL</h1>
            <p class="mt-2 text-muted">Gunakan surel dan kata sandi akun Anda.</p>

            <div class="mt-6">
                <x-status-sesi />
                @isset($galatUmum)
                    <div role="alert" class="mb-6 rounded-xl border-2 border-red-700 bg-red-50 p-4 font-medium text-red-900">{{ $galatUmum }}</div>
                @else
                    <x-ringkasan-galat />
                @endisset

                <form method="post" action="{{ route('masuk.proses') }}" class="space-y-5" novalidate>
                    @csrf
                    <x-isian name="email" label="Surel" type="email" autocomplete="username" inputmode="email" />
                    <x-isian name="password" label="Kata sandi" type="password" autocomplete="current-password" />
                    <label class="flex min-h-11 items-center gap-3 text-[0.95rem]">
                        <input type="checkbox" name="ingat" value="1" class="size-5 rounded border-2 border-gray-500 accent-brand-700">
                        Ingat saya di perangkat ini
                    </label>
                    <button class="btn-primary w-full">Masuk</button>
                    <p class="text-center text-[0.95rem]"><a href="{{ route('sandi.lupa') }}" class="font-semibold text-brand-700 underline underline-offset-2">Lupa kata sandi?</a></p>
                </form>
            </div>

            <p class="mt-6 border-t border-brand-100 pt-5 text-center text-[0.95rem] text-muted">
                @if (config('simbintal.pendaftaran_aktif'))
                    Belum punya akun? <a href="{{ route('daftar') }}" class="font-semibold text-brand-700 underline underline-offset-2">Daftar sebagai pemohon</a>
                @else
                    Pendaftaran akun pemohon belum dibuka. <a href="{{ route('layanan') }}" class="font-semibold text-brand-700 underline underline-offset-2">Lihat jadwal</a>
                @endif
            </p>
        </div>
    </div>
</div>
@endsection
