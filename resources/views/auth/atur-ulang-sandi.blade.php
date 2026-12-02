@extends('public.layouts.app')

@section('title', 'Atur ulang kata sandi | SIMBINTAL')

@section('content')
<div class="pola-geometris bg-cream py-12 md:py-16">
    <div class="container-page max-w-md">
        <div class="kotak-formulir">
            <h1 class="judul-bagian">Atur ulang kata sandi</h1>
            <p class="mt-2 text-muted">Tetapkan kata sandi baru. Anda akan keluar dari semua perangkat.</p>

            <div class="mt-6">
                <x-ringkasan-galat />
                <form method="post" action="{{ route('sandi.atur-ulang.simpan') }}" class="space-y-5" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="email" value="{{ $surel }}">
                    <x-isian name="sandi" label="Kata sandi baru" type="password" autocomplete="new-password" petunjuk="Minimal 10 karakter dengan huruf besar, huruf kecil, dan angka." />
                    <x-isian name="sandi_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" />
                    <button class="btn-primary w-full">Simpan kata sandi</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
