@extends('app.layouts.app')

@section('title', 'Detail usulan | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala ikon="user" :jejak="[['Verifikasi kecamatan', route('app.verifikasi-kecamatan')], ['Detail usulan', null]]">
    <x-slot:judul>{{ $pemohon->pengguna->name }}</x-slot:judul>
    <x-slot:sub>{{ $usulan->program->label() }} &middot; {{ $usulan->desaKelurahan->nama }}</x-slot:sub>
    <x-slot:info><div class="mt-3 flex flex-wrap gap-2"><x-app.lencana :status="$usulan->status" />@if ($usulan->terpilih_desa ?? false)<x-app.lencana nada="merek" ikon="star" label="Terpilih" />@endif</div></x-slot:info>
</x-app.kepala>

<div class="space-y-6">
    <section class="panel" aria-labelledby="judul-data">
        <div class="panel-kepala"><h2 id="judul-data" class="font-display text-lg font-semibold text-brand-900">Data pemohon</h2></div>
        <div class="panel-isi">
        <dl class="daftar-data">
            <div><dt>NIK</dt><dd>{{ $pemohon->nikTersamar() }}</dd></div>
            <div><dt>Nomor KK</dt><dd>{{ $pemohon->kkTersamar() ?? 'Belum diisi' }}</dd></div>
            @foreach ($usulan->data_program ?? [] as $k => $v)
                <div><dt>{{ \App\Modules\Usulan\Support\AturanFormulir::label($k) }}</dt><dd>{{ $v }}</dd></div>
            @endforeach
        </dl>
        </div>
    </section>

    <section class="panel" aria-labelledby="judul-berkas">
        <div class="panel-kepala"><h2 id="judul-berkas" class="font-display text-lg font-semibold text-brand-900">Berkas</h2></div>
        <div class="panel-isi">
        <ul class="grid gap-2 sm:grid-cols-2">
            @if ($urlKtp)<li><a href="{{ $urlKtp }}" target="_blank" rel="noopener" class="baris-tautan"><x-heroicon-o-paper-clip class="size-5 shrink-0 text-brand-600" aria-hidden="true" />KTP-el (akun)</a></li>@endif
            @foreach ($usulan->berkas as $b)
                @php($b2 = $urlBerkas[$b->jenis->value])
                <li>
                    @if ($b2['pdf'])
                        <a href="{{ $b2['url'] }}" target="_blank" rel="noopener" class="baris-tautan"><x-heroicon-o-paper-clip class="size-5 shrink-0 text-brand-600" aria-hidden="true" />{{ $b->jenis->label() }} (PDF)</a>
                    @else
                        <button type="button" class="baris-tautan w-full text-left" data-pratinjau="{{ $b2['url'] }}" data-judul="{{ $b->jenis->label() }}"><x-heroicon-o-eye class="size-5 shrink-0 text-brand-600" aria-hidden="true" />{{ $b->jenis->label() }}<span class="sr-only"> (pratinjau)</span></button>
                    @endif
                </li>
            @endforeach
        </ul>
        <dialog id="pratinjau" class="max-w-3xl rounded-xl p-4" aria-labelledby="pratinjau-judul">
            <h3 id="pratinjau-judul" class="font-bold"></h3>
            <img id="pratinjau-gambar" alt="" class="mt-3 max-h-[70vh] w-full object-contain">
            <form method="dialog" class="mt-3"><button class="btn-outline">Tutup</button></form>
        </dialog>
        </div>
    </section>

    @if ($penerimaLalu->isNotEmpty())
        <div role="status" class="flex items-start gap-3 rounded-xl border border-[#c3cdf0] bg-[#eef1fb] p-4 text-aksen-600"><x-heroicon-s-information-circle class="mt-0.5 size-5 shrink-0" aria-hidden="true" /><div>
            Tercatat sebagai penerima tahun sebelumnya (data impor):
            @foreach ($penerimaLalu as $pl){{ $pl->program->label() }} {{ $pl->tahun }}@if ($pl->nominal) (Rp{{ number_format($pl->nominal, 0, ',', '.') }})@endif{{ $loop->last ? '.' : ', ' }}@endforeach
        </div></div>
    @endif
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

    @if ($keputusan->isNotEmpty())
        <section class="panel" aria-labelledby="judul-keputusan">
        <div class="panel-kepala"><h2 id="judul-keputusan" class="font-display text-lg font-semibold text-brand-900">Keputusan sebelumnya</h2></div>
        <div class="panel-isi">
            <ul class="mt-3 space-y-1 text-sm">
                @foreach ($keputusan as $k)
                    <li>{{ $k->created_at?->translatedFormat('j F Y H:i') }} &middot; {{ str_replace('_', ' ', $k->jenjang) }}: <strong>{{ str_replace('_', ' ', $k->keputusan) }}</strong>@if ($k->catatan) &mdash; {{ $k->catatan }}@endif @if (! $k->berlaku) <em>(tidak berlaku lagi)</em>@endif</li>
                @endforeach
            </ul>
        </div>
    </section>
    @endif

    @if ($bisaKasi)
        <section class="panel" aria-labelledby="judul-putus">
        <div class="panel-kepala"><h2 id="judul-putus" class="font-display text-lg font-semibold text-brand-900">Keputusan verifikasi administrasi</h2></div>
        <div class="panel-isi">
            <form method="post" action="{{ route('app.verifikasi-kecamatan.putuskan', $usulan->ulid) }}" class="mt-3 space-y-3">
                @csrf
                <fieldset>
                    <legend class="sr-only">Keputusan</legend>
                    @foreach (['disetujui' => 'Disetujui', 'perlu_revisi' => 'Perlu revisi', 'ditolak' => 'Ditolak'] as $v => $l)
                        <label class="pilihan"><input type="radio" name="keputusan" value="{{ $v }}" required> {{ $l }}</label>
                    @endforeach
                </fieldset>
                <label class="block"><span class="font-semibold">Catatan (wajib selain disetujui)</span><textarea name="catatan" rows="3" maxlength="1000" class="mt-1 block kendali w-full"></textarea></label>
                <button class="btn-primary">Simpan keputusan</button>
            </form>
        </div>
    </section>
    @endif

    @if ($bisaRekomendasi)
        <section class="panel" aria-labelledby="judul-rek">
        <div class="panel-kepala"><h2 id="judul-rek" class="font-display text-lg font-semibold text-brand-900">Rekomendasi {{ $peran === 'camat' ? 'Camat' : 'Ketua MUI Kecamatan' }}</h2></div>
        <div class="panel-isi">
            <form method="post" action="{{ route('app.verifikasi-kecamatan.rekomendasi', $usulan->ulid) }}" class="mt-3 space-y-3">
                @csrf
                <fieldset>
                    <legend class="sr-only">Rekomendasi</legend>
                    <label class="pilihan"><input type="radio" name="keputusan" value="merekomendasikan" required> Merekomendasikan</label>
                    <label class="pilihan"><input type="radio" name="keputusan" value="mengembalikan"> Mengembalikan untuk revisi</label>
                </fieldset>
                <label class="block"><span class="font-semibold">Catatan (wajib bila dikembalikan)</span><textarea name="catatan" rows="3" maxlength="1000" class="mt-1 block kendali w-full"></textarea></label>
                <button class="btn-primary">Simpan rekomendasi</button>
            </form>
        </div>
    </section>
    @endif
</div>
@endsection
