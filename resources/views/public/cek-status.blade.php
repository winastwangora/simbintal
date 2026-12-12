@extends('public.layouts.app')

@section('title', 'Cek status usulan | Bagian Kesra Kabupaten Tangerang')

@section('content')
@include('public.partials.kepala-halaman', ['judul' => 'Cek status usulan', 'jejak' => [['Cek status usulan', null]]])
<div class="container-page grid gap-8 py-10 lg:grid-cols-[24rem_1fr]">
    <form method="post" action="{{ route('cek-status.periksa') }}" class="kartu h-fit space-y-5 p-6" novalidate>
        @csrf
        <p class="text-muted">Masukkan nomor usulan dan tanggal lahir. NIK tidak diminta di halaman ini.</p>
        <div>
            <label for="nomor" class="label-isian">Nomor usulan</label>
            <input id="nomor" name="nomor" value="{{ old('nomor', $hasil?->nomor) }}" maxlength="20" autocomplete="off" placeholder="GN-2027-0001234" class="input uppercase" aria-describedby="petunjuk-nomor @error('nomor') galat-nomor @enderror" @error('nomor') aria-invalid="true" @enderror required>
            <p id="petunjuk-nomor" class="mt-1 text-sm text-muted">Tertera di halaman Usulan saya setelah usulan dikirim.</p>
            @error('nomor')<p id="galat-nomor" role="alert" class="mt-1 text-sm font-medium text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="tanggal_lahir" class="label-isian">Tanggal lahir</label>
            <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir') }}" class="input" @error('tanggal_lahir') aria-invalid="true" aria-describedby="galat-tanggal" @enderror required>
            @error('tanggal_lahir')<p id="galat-tanggal" role="alert" class="mt-1 text-sm font-medium text-red-800">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary w-full">Cek status</button>
    </form>

    <section aria-labelledby="judul-hasil" aria-live="polite">
        @if ($hasil)
            <div class="kartu p-6">
                <h2 id="judul-hasil" class="font-display text-xl font-semibold text-brand-900">{{ $hasil->nomor }}</h2>
                <p class="mt-1 text-lg font-semibold">{{ $hasil->status->label() }}</p>
                <p class="text-muted">{{ $hasil->program->label() }}. {{ $hasil->desaKelurahan->jenis->value === 'kelurahan' ? 'Kelurahan' : 'Desa' }} {{ $hasil->desaKelurahan->nama }}, Kec. {{ $hasil->desaKelurahan->kecamatan->nama }}</p>
                <ol class="mt-6 space-y-3 border-l-2 border-brand-100 pl-5">
                    @foreach ($hasil->riwayat->sortBy('id') as $r)
                        <li>
                            <p class="font-semibold text-brand-900">{{ $r->ke->label() }}</p>
                            <p class="text-sm text-muted"><time datetime="{{ $r->created_at->toIso8601String() }}">{{ $r->created_at->translatedFormat('j F Y') }}</time></p>
                        </li>
                    @endforeach
                </ol>
            </div>
        @else
            <h2 id="judul-hasil" class="sr-only">Hasil</h2>
            <div class="kartu p-8 text-center text-muted">Status usulan tampil di sini. Masuk ke SIMBINTAL untuk melihat catatan verifikator dan memperbaiki usulan.</div>
        @endif
    </section>
</div>
@endsection
