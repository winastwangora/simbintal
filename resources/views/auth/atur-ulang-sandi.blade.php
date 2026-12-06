@extends('public.layouts.app')

@section('title', 'Atur ulang kata sandi | SIMBINTAL')

@section('content')
<x-auth.kartu judul="Atur ulang kata sandi" sub="Tetapkan kata sandi baru. Anda akan keluar dari semua perangkat." ikon="key">
    <x-ringkasan-galat />
    <form method="post" action="{{ route('sandi.atur-ulang.simpan') }}" class="space-y-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $surel }}">
        <x-isian name="sandi" label="Kata sandi baru" type="password" autocomplete="new-password" petunjuk="Minimal 10 karakter dengan huruf besar, huruf kecil, dan angka." />
        <x-isian name="sandi_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" />
        <button class="btn-primary w-full"><x-heroicon-o-check-circle class="size-5" aria-hidden="true" />Simpan kata sandi</button>
    </form>
</x-auth.kartu>
@endsection
