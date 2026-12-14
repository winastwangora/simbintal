@extends('app.layouts.app')

@section('title', 'Ubah kata sandi | SIMBINTAL')

@section('content')
<div class="mx-auto max-w-2xl">
    <x-app.kepala ikon="key">
        <x-slot:judul>Ubah kata sandi</x-slot:judul>
    </x-app.kepala>
    <p class="mt-4 text-muted">Masukkan kata sandi lama, lalu kata sandi baru. Setelah disimpan, sesi di perangkat lain akan keluar.</p>

    <x-status-sesi />
    <x-ringkasan-galat />
    <form method="post" action="{{ route('app.akun.sandi.simpan') }}" class="kotak-formulir mt-6 space-y-5" novalidate>
        @csrf
        <x-isian name="sandi_lama" label="Kata sandi lama" type="password" autocomplete="current-password" />
        <x-isian name="sandi" label="Kata sandi baru" type="password" autocomplete="new-password" petunjuk="Minimal {{ config('simbintal.sandi.panjang_min') }} karakter dengan huruf besar, huruf kecil, dan angka." />
        <x-isian name="sandi_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" />
        <button class="btn-primary w-full"><x-heroicon-o-check-circle class="size-5" aria-hidden="true" />Simpan kata sandi</button>
    </form>
</div>
@endsection
