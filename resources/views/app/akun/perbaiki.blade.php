@extends('app.layouts.app')

@section('title', ($perbaikan ? 'Perbaiki akun' : 'Ubah data akun').' | SIMBINTAL')

@section('content')
<div class="mx-auto max-w-2xl">
    <x-app.kepala ikon="pencil-square">
        <x-slot:judul>{{ $perbaikan ? 'Perbaiki akun' : 'Ubah data akun' }}</x-slot:judul>
    </x-app.kepala>
    @if ($perbaikan)
        <div role="note" class="mt-4 rounded-xl border-2 border-aksen-500 bg-aksen-100 p-4">
            <p class="font-semibold text-brand-900">Catatan operator desa/kelurahan</p>
            <p class="mt-1 text-ink">{{ $catatan ?? 'Tidak ada catatan.' }}</p>
        </div>
    @else
        <p class="mt-4 text-muted">Data akun, termasuk NIK dan Nomor KK, dapat diubah selama akun belum diverifikasi operator desa/kelurahan.</p>
    @endif

    <x-ringkasan-galat />
    <form method="post" action="{{ route('app.akun.perbaiki.simpan') }}" enctype="multipart/form-data" class="kotak-formulir mt-6 space-y-5" novalidate data-formulir-daftar>
        @csrf
        <x-isian name="nama" label="Nama lengkap" autocomplete="name" :nilai="$user->name" petunjuk="Sesuai KTP-el." />
        <x-isian name="nik" label="NIK" inputmode="numeric" autocomplete="off" maxlength="22" :nilai="$pemohon->nik" petunjuk="16 digit sesuai KTP-el." />
        <x-isian name="kk" label="Nomor Kartu Keluarga (KK)" inputmode="numeric" autocomplete="off" maxlength="22" :nilai="$pemohon->kk" petunjuk="16 digit sesuai Kartu Keluarga." />
        <div>
            <label for="isian-ktp" class="label-isian">Foto KTP-el baru <span class="font-normal text-muted">(opsional)</span></label>
            <input id="isian-ktp" name="ktp" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" aria-describedby="isian-ktp-petunjuk"
                   class="input cursor-pointer file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-brand-700 file:px-4 file:py-2 file:font-semibold file:text-white">
            <p id="isian-ktp-petunjuk" class="petunjuk-isian">Unggah ulang bila foto sebelumnya buram atau tidak terbaca. JPEG, PNG, atau WebP, maksimal 5 MB.</p>
            <p data-ktp-status class="petunjuk-isian" role="status"></p>
        </div>
        <button class="btn-primary w-full">{{ $perbaikan ? 'Kirim perbaikan' : 'Simpan perubahan' }}</button>
    </form>
</div>
@endsection
