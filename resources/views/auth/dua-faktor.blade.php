@extends('public.layouts.app')

@section('title', 'Verifikasi dua langkah | SIMBINTAL')

@section('content')
<div class="pola-geometris bg-cream py-12 md:py-16">
    <div class="container-page max-w-md">
        <div class="kotak-formulir">
            <h1 class="judul-bagian">Verifikasi dua langkah</h1>
            <p class="mt-2 text-muted">Masukkan kode 6 digit dari aplikasi autentikator Anda, atau salah satu kode pemulihan.</p>
            <div class="mt-6">
                <x-ringkasan-galat />
                <form method="post" action="{{ route('masuk.dua-faktor.proses') }}" class="space-y-5" novalidate>
                    @csrf
                    <x-isian name="kode" label="Kode verifikasi" autocomplete="one-time-code" inputmode="numeric" />
                    <button class="btn-primary w-full">Verifikasi</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
