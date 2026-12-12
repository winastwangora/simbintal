@extends('app.layouts.app')

@section('title', 'Periksa akun '.$pemohon->pengguna->name.' | SIMBINTAL')

@section('content')
<x-app.kepala ikon="identification" :jejak="[['Verifikasi akun pemohon', route('app.verifikasi-akun')], ['Detail akun', null]]">
    <x-slot:judul>{{ $pemohon->pengguna->name }}</x-slot:judul>
    <x-slot:sub>NIK {{ $pemohon->nikTersamar() }}</x-slot:sub>
    <x-slot:info><div class="mt-3"><x-app.lencana :status="$pemohon->pengguna->status" /></div></x-slot:info>
</x-app.kepala>

<div class="grid gap-6 lg:grid-cols-2">
    <section class="panel" aria-labelledby="judul-data">
        <div class="panel-kepala"><h2 id="judul-data" class="font-display text-lg font-semibold text-brand-900">Data pemohon</h2></div>
        <div class="panel-isi">
        <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-3 text-[0.95rem]">
            <dt class="text-muted">NIK</dt><dd class="font-mono">{{ $pemohon->nik }}</dd>
            <dt class="text-muted">Nomor KK</dt><dd class="font-mono">{{ $pemohon->kkTersamar() ?? 'Belum diisi' }}</dd>
            <dt class="text-muted">Surel</dt><dd class="break-all">{{ $pemohon->pengguna->email }}</dd>
            <dt class="text-muted">Ponsel</dt><dd>{{ $pemohon->pengguna->no_ponsel ?? '-' }}</dd>
            <dt class="text-muted">Domisili</dt><dd>{{ $pemohon->desaKelurahan->nama }}, Kec. {{ $pemohon->desaKelurahan->kecamatan->nama }}</dd>
            <dt class="text-muted">Program</dt><dd>{{ $pemohon->program->label() }}</dd>
            <dt class="text-muted">Mendaftar</dt><dd>{{ $pemohon->created_at?->translatedFormat('j F Y H:i') }}</dd>
        </dl>
        <p class="petunjuk-isian">Bandingkan NIK ini dengan foto KTP-el. Pembukaan NIK tercatat di log audit.</p>

        @if ($riwayat->isNotEmpty())
            <h3 class="mt-6 font-display font-bold text-brand-900">Riwayat keputusan</h3>
            <ol class="mt-2 space-y-2 text-sm">
                @foreach ($riwayat as $r)
                    <li class="rounded-lg bg-cream p-3"><strong>{{ ucfirst(str_replace('_', ' ', $r->keputusan)) }}</strong>, {{ $r->created_at?->translatedFormat('j F Y H:i') }}@if ($r->catatan)<br>{{ $r->catatan }}@endif</li>
                @endforeach
            </ol>
        @endif
        </div>
    </section>

    <section class="panel" aria-labelledby="judul-ktp">
        <div class="panel-kepala"><h2 id="judul-ktp" class="font-display text-lg font-semibold text-brand-900">Foto KTP-el</h2></div>
        <div class="panel-isi">
        @if ($urlKtp)
            <img src="{{ $urlKtp }}" alt="Foto KTP-el {{ $pemohon->pengguna->name }}" class="mt-4 h-auto w-full rounded-xl ring-1 ring-brand-100" loading="lazy">
            <p class="petunjuk-isian">Tautan foto berlaku 5 menit dan setiap pembukaan dicatat.</p>
        @else
            <p class="mt-4 text-muted">Belum ada foto KTP.</p>
        @endif
        </div>
    </section>
</div>

@if ($bisaPutuskan)
    <section aria-labelledby="judul-putusan" class="kartu mt-6 p-5 sm:p-6">
        <h2 id="judul-putusan" class="font-display text-lg font-bold text-brand-900">Keputusan</h2>
        <x-ringkasan-galat />
        <form method="post" action="{{ route('app.verifikasi-akun.putuskan', $pemohon->ulid) }}" class="mt-4 space-y-5" novalidate>
            @csrf
            <fieldset>
                <legend class="label-isian">Hasil pemeriksaan</legend>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach (['terverifikasi' => 'Terverifikasi', 'perlu_perbaikan' => 'Perlu perbaikan', 'ditolak' => 'Ditolak'] as $nilai => $label)
                        <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 border-gray-500 bg-white px-4 py-3 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                            <input type="radio" name="keputusan" value="{{ $nilai }}" required class="size-5 accent-brand-700" @checked(old('keputusan') === $nilai)>
                            <span class="font-medium">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label for="catatan" class="label-isian">Alasan <span class="font-normal text-muted">(wajib untuk perlu perbaikan dan ditolak)</span></label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="500" class="input" @error('catatan') aria-invalid="true" @enderror>{{ old('catatan') }}</textarea>
                <p class="petunjuk-isian">Alasan dikirim ke pemohon. Maksimal 500 karakter.</p>
            </div>
            <button class="btn-primary">Simpan keputusan</button>
        </form>
    </section>
@endif
@endsection
