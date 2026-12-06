@extends('public.layouts.app')

@section('title', 'Masuk | SIMBINTAL')

@section('content')
<x-auth.kartu judul="Masuk ke SIMBINTAL" sub="Gunakan surel dan kata sandi akun Anda." ikon="arrow-right-end-on-rectangle">
    <x-status-sesi />
    @isset($galatUmum)
        <div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border-2 border-red-700 bg-red-50 p-4 font-medium text-red-900"><x-heroicon-s-exclamation-triangle class="mt-0.5 size-5 shrink-0" aria-hidden="true" /><span>{{ $galatUmum }}</span></div>
    @else
        <x-ringkasan-galat />
    @endisset

    <form method="post" action="{{ route('masuk.proses') }}" class="space-y-5" novalidate>
        @csrf
        <x-isian name="email" label="Surel" type="email" autocomplete="username" inputmode="email" />
        <x-isian name="password" label="Kata sandi" type="password" autocomplete="current-password" />
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <label class="flex min-h-11 items-center gap-3 text-[0.95rem]">
                <input type="checkbox" name="ingat" value="1" class="size-5 rounded border-2 border-gray-500 accent-brand-700">
                Ingat saya di perangkat ini
            </label>
            <a href="{{ route('sandi.lupa') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 underline underline-offset-2">Lupa kata sandi?</a>
        </div>
        <button class="btn-primary w-full"><x-heroicon-o-arrow-right-end-on-rectangle class="size-5" aria-hidden="true" />Masuk</button>
    </form>

    <x-slot:kaki>
        @if (config('simbintal.pendaftaran_aktif'))
            Belum punya akun? <a href="{{ route('daftar') }}" class="font-semibold text-brand-700 underline underline-offset-2">Daftar sebagai pemohon</a>
        @else
            Pendaftaran akun pemohon belum dibuka. <a href="{{ route('layanan') }}" class="font-semibold text-brand-700 underline underline-offset-2">Lihat jadwal</a>
        @endif
    </x-slot:kaki>
</x-auth.kartu>
@endsection
