@extends('public.layouts.app')

@section('title', 'Aktivasi akun | SIMBINTAL')

@section('content')
<x-auth.kartu judul="Aktivasi akun" sub="Halo {{ $user->name }}. Tetapkan kata sandi untuk mengaktifkan akun Anda." ikon="key">
    <x-ringkasan-galat />
    <form method="post" action="{{ request()->fullUrl() }}" class="space-y-5" novalidate>
        @csrf
        <x-isian name="sandi" label="Kata sandi baru" type="password" autocomplete="new-password" minlength="10" petunjuk="Minimal 10 karakter dengan huruf besar, huruf kecil, dan angka." />
        <x-isian name="sandi_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" />
        <button class="btn-primary w-full"><x-heroicon-o-check-circle class="size-5" aria-hidden="true" />Aktifkan akun</button>
    </form>
</x-auth.kartu>
@endsection
