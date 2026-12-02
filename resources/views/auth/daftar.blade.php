@extends('public.layouts.app')

@section('title', 'Daftar akun pemohon | SIMBINTAL')

@section('content')
@include('public.partials.kepala-halaman', ['judul' => 'Daftar akun pemohon', 'keterangan' => 'Untuk calon penerima insentif Guru Ngaji atau Petugas Pemulasaran Jenazah. Pendaftaran dilakukan sendiri oleh calon penerima.', 'jejak' => [['Daftar', null]]])

<div class="container-page py-10 md:py-14">
    <div class="mx-auto max-w-2xl">
        <x-ringkasan-galat />
        @error('umum')
            <div role="alert" class="mb-6 rounded-xl border-2 border-red-700 bg-red-50 p-4 font-medium text-red-900">{{ $message }}</div>
        @enderror

        <form method="post" action="{{ route('daftar.simpan') }}" enctype="multipart/form-data" class="kotak-formulir space-y-6" novalidate data-formulir-daftar>
            @csrf

            <fieldset class="space-y-5">
                <legend class="font-display text-xl font-bold text-brand-900">Data diri</legend>
                <x-isian name="nik" label="NIK" inputmode="numeric" autocomplete="off" maxlength="22" petunjuk="16 digit sesuai KTP-el. Data ini dienkripsi dan hanya dipakai untuk verifikasi." />
                <x-isian name="nama" label="Nama lengkap" autocomplete="name" petunjuk="Sesuai KTP-el." />
                <div>
                    <label for="isian-desa_kelurahan_id" class="label-isian">Desa/kelurahan domisili</label>
                    <select id="isian-desa_kelurahan_id" name="desa_kelurahan_id" required aria-required="true" class="input"
                            @error('desa_kelurahan_id') aria-invalid="true" aria-describedby="isian-desa-galat" @enderror>
                        <option value="">Pilih desa/kelurahan</option>
                        @foreach ($desa as $kecamatan => $daftar)
                            <optgroup label="Kecamatan {{ $kecamatan }}">
                                @foreach ($daftar as $d)
                                    <option value="{{ $d->id }}" @selected((string) old('desa_kelurahan_id') === (string) $d->id)>{{ $d->nama }} ({{ $d->jenis->label() }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('desa_kelurahan_id')<p id="isian-desa-galat" class="galat-isian"><x-heroicon-s-exclamation-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" /><span><span class="sr-only">Galat: </span>{{ $message }}</span></p>@enderror
                    <p class="petunjuk-isian">Operator desa/kelurahan ini yang akan memverifikasi akun Anda.</p>
                </div>

                <fieldset>
                    <legend class="label-isian">Program yang dituju</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($program as $nilai => $label)
                            <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 border-gray-500 bg-white px-4 py-3 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                                <input type="radio" name="program" value="{{ $nilai }}" required class="size-5 accent-brand-700" @checked(old('program') === $nilai)>
                                <span class="font-medium">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('program')<p class="galat-isian"><span><span class="sr-only">Galat: </span>{{ $message }}</span></p>@enderror
                </fieldset>
            </fieldset>

            <fieldset class="space-y-5 border-t border-brand-100 pt-6">
                <legend class="font-display text-xl font-bold text-brand-900">Kontak dan keamanan</legend>
                <x-isian name="email" label="Surel" type="email" autocomplete="email" inputmode="email" petunjuk="Kode verifikasi dikirim ke surel ini, dan dipakai untuk masuk." />
                <x-isian name="no_ponsel" label="Nomor ponsel" type="tel" autocomplete="tel" inputmode="tel" :wajib="false" petunjuk="Contoh: 081234567890." />
                <x-isian name="sandi" label="Kata sandi" type="password" autocomplete="new-password" petunjuk="Minimal 10 karakter dengan huruf besar, huruf kecil, dan angka." />
                <x-isian name="sandi_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" />
            </fieldset>

            <fieldset class="space-y-3 border-t border-brand-100 pt-6">
                <legend class="font-display text-xl font-bold text-brand-900">Foto KTP-el</legend>
                <div>
                    <label for="isian-ktp" class="label-isian">Foto KTP-el</label>
                    <input id="isian-ktp" name="ktp" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" required aria-required="true"
                           class="input cursor-pointer file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-brand-700 file:px-4 file:py-2 file:font-semibold file:text-white"
                           @error('ktp') aria-invalid="true" aria-describedby="isian-ktp-galat isian-ktp-petunjuk" @else aria-describedby="isian-ktp-petunjuk" @enderror>
                    <p id="isian-ktp-petunjuk" class="petunjuk-isian">Potret langsung KTP-el dengan kamera ponsel di tempat terang. Format JPEG, PNG, atau WebP, maksimal 5 MB. Gambar diperkecil otomatis.</p>
                    @error('ktp')<p id="isian-ktp-galat" class="galat-isian"><x-heroicon-s-exclamation-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" /><span><span class="sr-only">Galat: </span>{{ $message }}</span></p>@enderror
                    <p data-ktp-status class="petunjuk-isian" role="status"></p>
                </div>
            </fieldset>

            <div class="border-t border-brand-100 pt-6">
                <div class="rounded-xl bg-cream p-4 text-sm leading-relaxed text-ink">
                    <h2 class="font-display text-base font-bold text-brand-900">Pemberitahuan privasi</h2>
                    <p class="mt-1">Data pribadi Anda (NIK, foto KTP-el, kontak) dipakai hanya untuk memverifikasi dan memproses usulan insentif oleh Bagian Kesra dan perangkat daerah terkait. Data disimpan terenkripsi, tidak dijual, dan tidak dibagikan di luar proses tersebut.</p>
                </div>
                <label class="mt-4 flex min-h-11 items-start gap-3">
                    <input type="checkbox" name="setuju" value="1" required aria-required="true" class="mt-1 size-5 shrink-0 rounded border-2 border-gray-500 accent-brand-700" @checked(old('setuju'))>
                    <span class="text-[0.95rem]">Saya menyatakan data yang saya isi benar dan menyetujui pemberitahuan privasi di atas.</span>
                </label>
                @error('setuju')<p class="galat-isian"><span><span class="sr-only">Galat: </span>{{ $message }}</span></p>@enderror
            </div>

            <button class="btn-primary w-full">Buat akun</button>
            <p class="text-center text-[0.95rem] text-muted">Sudah punya akun? <a href="{{ route('masuk') }}" class="font-semibold text-brand-700 underline underline-offset-2">Masuk</a></p>
        </form>
    </div>
</div>
@endsection
