@extends('app.layouts.app')

@section('title', 'Detail usulan | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala ikon="user" :jejak="[['Verifikasi desa/kelurahan', route('app.verifikasi-desa')], ['Detail usulan', null]]">
    <x-slot:judul>{{ $pemohon->pengguna->name }}</x-slot:judul>
    <x-slot:sub>{{ $usulan->program->label() }}</x-slot:sub>
    <x-slot:info><div class="mt-3 flex flex-wrap gap-2"><x-app.lencana :status="$usulan->status" />@if ($usulan->terpilih_desa ?? false)<x-app.lencana nada="merek" ikon="star" label="Terpilih" />@endif</div></x-slot:info>
</x-app.kepala>

<div class="space-y-6">
    <section class="panel" aria-labelledby="judul-data">
        <div class="panel-kepala"><h2 id="judul-data" class="font-display text-lg font-semibold text-brand-900">Data pemohon</h2></div>
        <div class="panel-isi">
        <dl class="daftar-data">
            <div><dt>NIK</dt><dd>{{ $pemohon->nik }}</dd></div>
            <div><dt>Nomor KK</dt><dd>{{ $pemohon->kkTersamar() ?? 'Belum diisi' }}</dd></div>
            @foreach ($usulan->data_program ?? [] as $k => $v)
                <div><dt>{{ \App\Modules\Usulan\Support\AturanFormulir::label($k) }}</dt><dd>{{ $v }}</dd></div>
            @endforeach
        </dl>
        @if ($urlKtp)<p class="mt-3"><a href="{{ $urlKtp }}" target="_blank" rel="noopener" class="baris-tautan"><x-heroicon-o-paper-clip class="size-5 shrink-0 text-brand-600" aria-hidden="true" />Lihat KTP-el</a></p>@endif
        </div>
    </section>

    <section class="panel" aria-labelledby="judul-berkas">
        <div class="panel-kepala"><h2 id="judul-berkas" class="font-display text-lg font-semibold text-brand-900">Berkas</h2></div>
        <div class="panel-isi">
        <ul class="grid gap-2 sm:grid-cols-2">
            @foreach ($usulan->berkas as $b)
                <li><a href="{{ $urlBerkas[$b->jenis->value] }}" target="_blank" rel="noopener" class="baris-tautan"><x-heroicon-o-paper-clip class="size-5 shrink-0 text-brand-600" aria-hidden="true" />{{ $b->jenis->label() }}</a></li>
            @endforeach
        </ul>
        </div>
    </section>

    <section class="panel" aria-labelledby="judul-validasi">
        <div class="panel-kepala"><h2 id="judul-validasi" class="font-display text-lg font-semibold text-brand-900">Hasil validasi</h2></div>
        <div class="panel-isi">
        @if ($validasi->isEmpty())
            <p class="mt-2 text-muted">Belum ada hasil validasi.</p>
        @else
            <ul class="mt-3 space-y-2">
                @foreach ($validasi as $h)
                    <li class="flex items-start gap-2 text-sm">
                        <span class="lencana shrink-0 {{ $h->hasil->value === 'diblokir' ? 'lencana-bahaya' : ($h->hasil->value === 'lolos' ? 'lencana-sukses' : 'lencana-peringatan') }}">{{ $h->hasil->label() }}</span>
                        <span>{{ $h->pesan }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        </div>
    </section>

    @if ($usulan->status === \App\Modules\Usulan\Enums\StatusUsulan::Dikirim)
        <section class="panel" aria-labelledby="judul-pilih">
        <div class="panel-kepala"><h2 id="judul-pilih" class="font-display text-lg font-semibold text-brand-900">Pemilihan kuota</h2></div>
        <div class="panel-isi">
            <p class="mt-1 text-muted">Terpilih {{ $kuota?->terpilih ?? 0 }} dari {{ $kuota === null ? 'kuota belum ditetapkan' : ($kuota->jumlah ?? 'tanpa batas') }}.</p>
            @if ($bisaUbah)
                <form method="post" action="{{ route($usulan->terpilih_desa ? 'app.verifikasi-desa.batal' : 'app.verifikasi-desa.pilih', $usulan->ulid) }}" class="mt-4">
                    @csrf
                    <button class="{{ $usulan->terpilih_desa ? 'btn-outline' : 'btn-primary' }}">{{ $usulan->terpilih_desa ? 'Batalkan pilihan' : 'Pilih usulan ini' }}</button>
                </form>
            @else
                <p class="mt-2 text-muted">Pemilihan tidak dapat diubah saat ini (di luar jadwal atau sudah diajukan).</p>
            @endif
        </div>
    </section>
    @if ($bisaUbah)
        <section class="panel" aria-labelledby="judul-kembalikan">
        <div class="panel-kepala"><h2 id="judul-kembalikan" class="font-display text-lg font-semibold text-brand-900">Kembalikan ke pemohon</h2></div>
        <div class="panel-isi">
            <p class="mt-1 text-muted">Bila data atau berkas belum lengkap atau tidak sesuai, kembalikan dengan catatan. Pilihan kuota untuk usulan ini dilepas, dan usulan kembali ke antrean desa setelah pemohon mengajukan ulang.</p>
            <form method="post" action="{{ route('app.verifikasi-desa.kembalikan', $usulan->ulid) }}" class="mt-4 space-y-3">
                @csrf
                <label class="block"><span class="font-semibold">Catatan untuk pemohon</span><textarea name="catatan" rows="3" maxlength="1000" required class="kendali mt-1 block w-full" placeholder="Contoh: Foto KTP-el buram. Unggah ulang foto yang jelas."></textarea></label>
                <button class="btn-outline">Kembalikan ke pemohon</button>
            </form>
        </div>
    </section>
    @endif
    @endif
</div>
@endsection
