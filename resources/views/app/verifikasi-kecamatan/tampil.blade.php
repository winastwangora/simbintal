@extends('app.layouts.app')

@section('title', 'Detail usulan | SIMBINTAL')

@section('content')
<x-status-sesi />
<nav aria-label="Remah roti" class="mb-2 text-sm"><a href="{{ route('app.verifikasi-kecamatan') }}" class="inline-flex min-h-11 items-center text-muted hover:text-brand-800 hover:underline">Verifikasi kecamatan</a></nav>
<h1 class="judul-bagian">{{ $pemohon->pengguna->name }}</h1>
<p class="mt-1 text-muted">{{ $usulan->program->label() }} &middot; {{ $usulan->desaKelurahan->nama }} &middot; {{ $usulan->status->label() }}</p>

<div class="mt-6 space-y-6">
    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-data">
        <h2 id="judul-data" class="font-display text-lg font-bold text-brand-900">Data pemohon</h2>
        <dl class="mt-3 grid gap-2 sm:grid-cols-2">
            <div><dt class="text-sm text-muted">NIK</dt><dd class="font-semibold">{{ $pemohon->nik }}</dd></div>
            @foreach ($usulan->data_program ?? [] as $k => $v)
                <div><dt class="text-sm text-muted">{{ str_replace('_', ' ', $k) }}</dt><dd class="font-semibold">{{ $v }}</dd></div>
            @endforeach
        </dl>
    </section>

    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-berkas">
        <h2 id="judul-berkas" class="font-display text-lg font-bold text-brand-900">Berkas</h2>
        <ul class="mt-3 space-y-1">
            @if ($urlKtp)<li><a href="{{ $urlKtp }}" target="_blank" rel="noopener" class="underline">KTP-el (akun)</a></li>@endif
            @foreach ($usulan->berkas as $b)
                @php($b2 = $urlBerkas[$b->jenis->value])
                <li>
                    @if ($b2['pdf'])
                        <a href="{{ $b2['url'] }}" target="_blank" rel="noopener" class="underline">{{ $b->jenis->label() }} (PDF)</a>
                    @else
                        <button type="button" class="underline" data-pratinjau="{{ $b2['url'] }}" data-judul="{{ $b->jenis->label() }}">{{ $b->jenis->label() }}</button>
                    @endif
                </li>
            @endforeach
        </ul>
        <dialog id="pratinjau" class="max-w-3xl rounded-xl p-4" aria-labelledby="pratinjau-judul">
            <h3 id="pratinjau-judul" class="font-bold"></h3>
            <img id="pratinjau-gambar" alt="" class="mt-3 max-h-[70vh] w-full object-contain">
            <form method="dialog" class="mt-3"><button class="btn-outline">Tutup</button></form>
        </dialog>
        <script>
            document.querySelectorAll('[data-pratinjau]').forEach((t) => t.addEventListener('click', () => {
                const d = document.getElementById('pratinjau');
                document.getElementById('pratinjau-judul').textContent = t.dataset.judul;
                document.getElementById('pratinjau-gambar').src = t.dataset.pratinjau;
                document.getElementById('pratinjau-gambar').alt = t.dataset.judul;
                d.showModal();
            }));
        </script>
    </section>

    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-validasi">
        <h2 id="judul-validasi" class="font-display text-lg font-bold text-brand-900">Hasil validasi</h2>
        @if ($validasi->isEmpty())
            <p class="mt-2 text-muted">Belum ada hasil validasi.</p>
        @else
            <ul class="mt-3 space-y-2">
                @foreach ($validasi as $h)
                    <li class="flex items-start gap-2 text-sm">
                        <span class="shrink-0 rounded-full border-2 px-2 py-0.5 font-semibold {{ $h->hasil->value === 'diblokir' ? 'border-red-700 text-red-800' : ($h->hasil->value === 'lolos' ? 'border-brand-600 text-brand-900' : 'border-aksen-500 text-ink') }}">{{ $h->hasil->label() }}</span>
                        <span>{{ $h->pesan }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($keputusan->isNotEmpty())
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-keputusan">
            <h2 id="judul-keputusan" class="font-display text-lg font-bold text-brand-900">Keputusan sebelumnya</h2>
            <ul class="mt-3 space-y-1 text-sm">
                @foreach ($keputusan as $k)
                    <li>{{ $k->created_at?->translatedFormat('j F Y H:i') }} &middot; {{ str_replace('_', ' ', $k->jenjang) }}: <strong>{{ str_replace('_', ' ', $k->keputusan) }}</strong>@if ($k->catatan) &mdash; {{ $k->catatan }}@endif @if (! $k->berlaku) <em>(tidak berlaku lagi)</em>@endif</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($bisaKasi)
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-putus">
            <h2 id="judul-putus" class="font-display text-lg font-bold text-brand-900">Keputusan verifikasi administrasi</h2>
            <form method="post" action="{{ route('app.verifikasi-kecamatan.putuskan', $usulan->ulid) }}" class="mt-3 space-y-3">
                @csrf
                <fieldset>
                    <legend class="sr-only">Keputusan</legend>
                    @foreach (['disetujui' => 'Disetujui', 'perlu_revisi' => 'Perlu revisi', 'ditolak' => 'Ditolak'] as $v => $l)
                        <label class="mr-4 inline-flex min-h-11 items-center gap-2"><input type="radio" name="keputusan" value="{{ $v }}" required> {{ $l }}</label>
                    @endforeach
                </fieldset>
                <label class="block"><span class="font-semibold">Catatan (wajib selain disetujui)</span><textarea name="catatan" rows="3" maxlength="1000" class="mt-1 w-full rounded-lg border-2 border-gray-500 p-2"></textarea></label>
                <button class="btn-primary">Simpan keputusan</button>
            </form>
        </section>
    @endif

    @if ($bisaRekomendasi)
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-rek">
            <h2 id="judul-rek" class="font-display text-lg font-bold text-brand-900">Rekomendasi {{ $peran === 'camat' ? 'Camat' : 'Ketua MUI Kecamatan' }}</h2>
            <form method="post" action="{{ route('app.verifikasi-kecamatan.rekomendasi', $usulan->ulid) }}" class="mt-3 space-y-3">
                @csrf
                <fieldset>
                    <legend class="sr-only">Rekomendasi</legend>
                    <label class="mr-4 inline-flex min-h-11 items-center gap-2"><input type="radio" name="keputusan" value="merekomendasikan" required> Merekomendasikan</label>
                    <label class="mr-4 inline-flex min-h-11 items-center gap-2"><input type="radio" name="keputusan" value="mengembalikan"> Mengembalikan untuk revisi</label>
                </fieldset>
                <label class="block"><span class="font-semibold">Catatan (wajib bila dikembalikan)</span><textarea name="catatan" rows="3" maxlength="1000" class="mt-1 w-full rounded-lg border-2 border-gray-500 p-2"></textarea></label>
                <button class="btn-primary">Simpan rekomendasi</button>
            </form>
        </section>
    @endif
</div>
@endsection
