@extends('public.layouts.app')

@section('title', 'Lupa kata sandi | SIMBINTAL')

@section('content')
<div class="pola-geometris bg-cream py-12 md:py-16">
    <div class="container-page max-w-md">
        <div class="kotak-formulir">
            <h1 class="judul-bagian">Lupa kata sandi</h1>
            <p class="mt-2 text-muted">Masukkan surel akun Anda. Kami kirim tautan untuk mengatur ulang kata sandi.</p>

            <div class="mt-6">
                <x-ringkasan-galat />
                <form method="post" action="{{ route('sandi.lupa.kirim') }}" class="space-y-5" novalidate>
                    @csrf
                    <x-isian name="email" label="Surel" type="email" autocomplete="username" inputmode="email" />
                    <button class="btn-primary w-full">Kirim tautan</button>
                </form>
            </div>

            <p class="mt-6 border-t border-brand-100 pt-5 text-center text-[0.95rem]">
                <a href="{{ route('masuk') }}" class="font-semibold text-brand-700 underline underline-offset-2">Kembali ke halaman masuk</a>
            </p>
        </div>
    </div>
</div>
@endsection
