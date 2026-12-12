@extends('public.layouts.app')

@section('title', 'Daftar akun pemohon | SIMBINTAL')

@section('content')
@include('public.partials.kepala-halaman', ['judul' => 'Daftar akun pemohon', 'keterangan' => 'Untuk calon penerima insentif Guru Ngaji atau Petugas Pemulasaran Jenazah. Pendaftaran dilakukan sendiri oleh calon penerima.', 'jejak' => [['Daftar', null]]])

@php
    $ikonProgram = ['guru_ngaji' => 'book-open', 'pemulasaran_jenazah' => 'hand-raised'];
    $ketProgram = ['guru_ngaji' => 'Mengajar mengaji di desa/kelurahan Anda.', 'pemulasaran_jenazah' => 'Melayani pemulasaran jenazah di lingkungan Anda.'];
    $nomor = fn (int $n, string $ikon) => '<span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-brand-800 font-display text-base font-bold text-white shadow-sm" aria-hidden="true">'.$n.'</span>';
@endphp
<div class="container-page py-10 md:py-14">
    <div class="grid gap-8 lg:grid-cols-[1fr_20rem] lg:items-start xl:gap-12">
    <div class="min-w-0">
        <x-ringkasan-galat />
        @error('umum')
            <div role="alert" class="mb-6 rounded-xl border-2 border-red-700 bg-red-50 p-4 font-medium text-red-900">{{ $message }}</div>
        @enderror

        <form method="post" action="{{ route('daftar.simpan') }}" enctype="multipart/form-data" class="kotak-formulir space-y-8" novalidate data-formulir-daftar>
            <p class="flex items-center gap-2 rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-900"><x-heroicon-s-information-circle class="size-5 shrink-0 text-brand-600" aria-hidden="true" /><span>Semua isian wajib, kecuali yang bertanda <span class="font-semibold">(opsional)</span>. Pengisian sekitar 5 menit.</span></p>
            @csrf

            <fieldset class="space-y-5">
                <legend class="mb-1 flex items-center gap-3 font-display text-xl font-semibold text-brand-900">{!! $nomor(1, 'user') !!}<span>Data diri<span class="sr-only">, langkah 1 dari 4</span></span></legend>
                <x-isian name="nik" label="NIK" inputmode="numeric" autocomplete="off" maxlength="22" petunjuk="16 digit sesuai KTP-el. Data ini dienkripsi dan hanya dipakai untuk verifikasi." />
                <x-isian name="kk" label="Nomor Kartu Keluarga (KK)" inputmode="numeric" autocomplete="off" maxlength="22" petunjuk="16 digit sesuai Kartu Keluarga. Dienkripsi dan dipakai untuk memeriksa anggota keluarga yang juga mengajukan." />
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
                            <label class="group flex min-h-12 cursor-pointer items-start gap-3 rounded-xl border-2 border-gray-500 bg-white p-4 transition-colors hover:bg-brand-50 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50 has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-aksen-500">
                                <input type="radio" name="program" value="{{ $nilai }}" required class="mt-1 size-5 accent-brand-700" @checked(old('program') === $nilai)>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-2 font-semibold text-brand-900">@svg('heroicon-o-'.($ikonProgram[$nilai] ?? 'star'), 'size-5 text-brand-600', ['aria-hidden' => 'true']){{ $label }}</span>
                                    @if (isset($ketProgram[$nilai]))<span class="mt-0.5 block text-sm text-muted">{{ $ketProgram[$nilai] }}</span>@endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('program')<p class="galat-isian"><span><span class="sr-only">Galat: </span>{{ $message }}</span></p>@enderror
                </fieldset>
            </fieldset>

            <fieldset class="space-y-5 border-t border-brand-100 pt-8">
                <legend class="mb-1 flex items-center gap-3 font-display text-xl font-semibold text-brand-900">{!! $nomor(2, 'lock-closed') !!}<span>Kontak dan keamanan<span class="sr-only">, langkah 2 dari 4</span></span></legend>
                <x-isian name="email" label="Surel" type="email" autocomplete="email" inputmode="email" petunjuk="Kode verifikasi dikirim ke surel ini, dan dipakai untuk masuk." />
                <x-isian name="no_ponsel" label="Nomor ponsel" type="tel" autocomplete="tel" inputmode="tel" :wajib="false" petunjuk="Contoh: 081234567890." />
                <x-isian name="sandi" label="Kata sandi" type="password" autocomplete="new-password" petunjuk="Minimal 10 karakter dengan huruf besar, huruf kecil, dan angka." />
                <x-isian name="sandi_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" />
            </fieldset>

            <fieldset class="space-y-3 border-t border-brand-100 pt-8">
                <legend class="mb-1 flex items-center gap-3 font-display text-xl font-semibold text-brand-900">{!! $nomor(3, 'identification') !!}<span>Foto KTP-el<span class="sr-only">, langkah 3 dari 4</span></span></legend>
                <div>
                    <label for="isian-ktp" class="label-isian">Foto KTP-el</label>
                    <div class="rounded-2xl border-2 border-dashed border-brand-300 bg-brand-50/60 p-5 text-center">
                        <span class="mx-auto mb-3 inline-flex size-14 items-center justify-center rounded-full bg-white text-brand-600 shadow-sm" aria-hidden="true"><x-heroicon-o-camera class="size-7" /></span>
                        <p class="mb-3 text-sm font-medium text-brand-900" aria-hidden="true">Ambil foto atau pilih berkas</p>
                    @if ($ktpTersimpan)
                        <p class="mb-3 flex items-center justify-center gap-2 text-sm font-semibold text-emerald-800" role="status"><x-heroicon-s-check-circle class="size-5 shrink-0" aria-hidden="true" />Foto KTP-el sudah terunggah. Pilih foto lain hanya bila ingin mengganti.</p>
                    @endif
                    <input id="isian-ktp" name="ktp" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" @unless ($ktpTersimpan) required aria-required="true" @endunless
                           class="input max-w-full cursor-pointer bg-white text-sm file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-brand-700 file:px-4 file:py-2 file:font-semibold file:text-white"
                           @error('ktp') aria-invalid="true" aria-describedby="isian-ktp-galat isian-ktp-petunjuk" @else aria-describedby="isian-ktp-petunjuk" @enderror>
                    </div>
                    <p id="isian-ktp-petunjuk" class="petunjuk-isian">Potret langsung KTP-el dengan kamera ponsel di tempat terang. Format JPEG, PNG, atau WebP, maksimal 5 MB. Gambar diperkecil otomatis.</p>
                    @error('ktp')<p id="isian-ktp-galat" class="galat-isian"><x-heroicon-s-exclamation-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" /><span><span class="sr-only">Galat: </span>{{ $message }}</span></p>@enderror
                    <p data-ktp-status class="petunjuk-isian" role="status"></p>
                </div>
            </fieldset>

            <div class="border-t border-brand-100 pt-8">
                <h2 class="mb-4 flex items-center gap-3 font-display text-xl font-semibold text-brand-900">{!! $nomor(4, 'shield-check') !!}<span>Persetujuan<span class="sr-only">, langkah 4 dari 4</span></span></h2>
                <div class="rounded-xl border border-brand-100 bg-cream p-4 text-sm leading-relaxed text-ink">
                    <h3 class="flex items-center gap-2 font-display text-base font-semibold text-brand-900"><x-heroicon-o-shield-check class="size-5 text-brand-600" aria-hidden="true" />Pemberitahuan privasi</h3>
                    <p class="mt-1">Data pribadi Anda (NIK, foto KTP-el, kontak) dipakai hanya untuk memverifikasi dan memproses usulan insentif oleh Bagian Kesra dan perangkat daerah terkait. Data disimpan terenkripsi, tidak dijual, dan tidak dibagikan di luar proses tersebut.</p>
                </div>
                <label class="mt-4 flex min-h-11 items-start gap-3">
                    <input type="checkbox" name="setuju" value="1" required aria-required="true" class="mt-1 size-5 shrink-0 rounded border-2 border-gray-500 accent-brand-700" @checked(old('setuju'))>
                    <span class="text-[0.95rem]">Saya menyatakan data yang saya isi benar dan menyetujui pemberitahuan privasi di atas.</span>
                </label>
                @error('setuju')<p class="galat-isian"><span><span class="sr-only">Galat: </span>{{ $message }}</span></p>@enderror
            </div>

            <button class="btn-primary w-full text-lg"><x-heroicon-o-user-plus class="size-5" aria-hidden="true" />Buat akun</button>
            <p class="text-center text-[0.95rem] text-muted">Sudah punya akun? <a href="{{ route('masuk') }}" class="font-semibold text-brand-700 underline underline-offset-2">Masuk</a></p>
        </form>
    </div>

    <aside class="space-y-6 lg:sticky lg:top-28" aria-labelledby="judul-alur">
        <div class="kartu p-6">
            <h2 id="judul-alur" class="flex items-center gap-2 font-display text-lg font-semibold text-brand-900"><x-heroicon-o-map class="size-5 text-brand-600" aria-hidden="true" />Setelah mendaftar</h2>
            <ol class="mt-4 space-y-4">
                @foreach ([
                    ['envelope', 'Verifikasi surel', 'Masukkan kode yang dikirim ke surel Anda.'],
                    ['home-modern', 'Diperiksa desa/kelurahan', 'Operator mencocokkan data dan foto KTP-el.'],
                    ['document-text', 'Lengkapi usulan', 'Isi data program dan unggah berkas saat pendaftaran dibuka.'],
                    ['bell-alert', 'Pantau status', 'Setiap perubahan dikabarkan lewat pemberitahuan.'],
                ] as $i => [$ikon, $judul, $ket])
                    <li class="flex gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700 ring-1 ring-brand-100" aria-hidden="true">@svg('heroicon-o-'.$ikon, 'size-5')</span>
                        <span><span class="block font-semibold text-ink">{{ $i + 1 }}. {{ $judul }}</span><span class="text-sm text-muted">{{ $ket }}</span></span>
                    </li>
                @endforeach
            </ol>
        </div>
        <div class="rounded-[var(--radius-card)] border border-aksen-300 bg-aksen-100 p-6">
            <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-brand-900"><x-heroicon-o-clipboard-document-check class="size-5 text-brand-600" aria-hidden="true" />Siapkan</h2>
            <ul class="mt-3 space-y-2 text-[0.95rem] text-ink">
                @foreach (['KTP-el asli untuk difoto', 'Surel aktif yang bisa Anda buka', 'Ponsel dengan kamera'] as $siap)
                    <li class="flex items-start gap-2"><x-heroicon-m-check-circle class="mt-0.5 size-5 shrink-0 text-brand-700" aria-hidden="true" />{{ $siap }}</li>
                @endforeach
            </ul>
            <a href="{{ route('layanan') }}" class="mt-4 inline-flex min-h-11 items-center gap-1 font-semibold text-brand-700 underline-offset-2 hover:underline">Baca syarat lengkap <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" /></a>
        </div>
    </aside>
    </div>
</div>
@endsection
