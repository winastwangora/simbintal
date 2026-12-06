@extends('public.layouts.app')

@section('title', 'Verifikasi dua langkah | SIMBINTAL')

@section('content')
<x-auth.kartu judul="Verifikasi dua langkah" sub="Masukkan kode 6 digit dari aplikasi autentikator Anda, atau salah satu kode pemulihan." ikon="device-phone-mobile" langkah="Langkah 2 dari 2">
    <x-ringkasan-galat />
    <form method="post" action="{{ route('masuk.dua-faktor.proses') }}" class="space-y-5" novalidate>
        @csrf
        <x-isian name="kode" label="Kode verifikasi" autocomplete="one-time-code" inputmode="numeric" class="font-mono text-xl tracking-[0.3em]" />
        <button class="btn-primary w-full"><x-heroicon-o-shield-check class="size-5" aria-hidden="true" />Verifikasi</button>
    </form>
    <p class="mt-5 flex items-start gap-2 rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-900"><x-heroicon-s-information-circle class="size-5 shrink-0 text-brand-600" aria-hidden="true" /><span>Tidak memegang perangkat autentikator? Masukkan salah satu kode pemulihan yang Anda simpan saat mengaktifkan verifikasi dua langkah. Tiap kode hanya berlaku sekali.</span></p>
</x-auth.kartu>
@endsection
