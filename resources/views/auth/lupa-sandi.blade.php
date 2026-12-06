@extends('public.layouts.app')

@section('title', 'Lupa kata sandi | SIMBINTAL')

@section('content')
<x-auth.kartu judul="Lupa kata sandi" sub="Masukkan surel akun Anda. Kami kirim tautan untuk mengatur ulang kata sandi." ikon="lock-open">
    <x-ringkasan-galat />
    <form method="post" action="{{ route('sandi.lupa.kirim') }}" class="space-y-5" novalidate>
        @csrf
        <x-isian name="email" label="Surel" type="email" autocomplete="username" inputmode="email" />
        <button class="btn-primary w-full"><x-heroicon-o-paper-airplane class="size-5" aria-hidden="true" />Kirim tautan</button>
    </form>

    <x-slot:kaki>
        <a href="{{ route('masuk') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-brand-700 underline underline-offset-2"><x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />Kembali ke halaman masuk</a>
    </x-slot:kaki>
</x-auth.kartu>
@endsection
