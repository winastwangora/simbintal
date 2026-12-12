@extends('app.layouts.app')

@section('title', 'Daftar nominatif | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala ikon="queue-list" :jejak="[['Validasi kabupaten', route('app.verifikasi-kabupaten')], ['Daftar nominatif', null]]">
    <x-slot:judul>Daftar nominatif: {{ $program->label() }}</x-slot:judul>
    <x-slot:sub>Tahun anggaran {{ $tahun->tahun }}. {{ $disetujui }} usulan disetujui MUI Kabupaten; {{ $nominatif }} sudah masuk nominatif.</x-slot:sub>
</x-app.kepala>

<div class="space-y-6">
    <section class="panel" aria-labelledby="judul-status">
        <div class="panel-kepala"><h2 id="judul-status" class="font-display text-lg font-semibold text-brand-900">Status</h2></div>
        <div class="panel-isi">
        @if ($daftar?->terkunci)
            <p class="mt-2 font-semibold text-brand-900" role="status">Terkunci pada {{ $daftar->dikunci_pada?->translatedFormat('j F Y H:i') }}.</p>
        @else
            <p class="mt-2 text-muted">Belum dikunci.</p>
        @endif
        <p class="mt-1 text-sm text-muted">Validasi massal terakhir: {{ $daftar?->validasi_massal_pada?->translatedFormat('j F Y H:i') ?? 'belum pernah' }}.@if ($progres) Progres: {{ $progres['selesai'] }}/{{ $progres['total'] }} ({{ $progres['status'] }}).@endif</p>
        </div>
    </section>

    @if ($admin)
        <section class="panel" aria-labelledby="judul-aksi">
        <div class="panel-kepala"><h2 id="judul-aksi" class="font-display text-lg font-semibold text-brand-900">Tindakan</h2></div>
        <div class="panel-isi">
            <div class="mt-3 flex flex-wrap gap-3">
                <form method="post" action="{{ route('app.verifikasi-kabupaten.validasi-massal', $program->value) }}">@csrf<button class="btn-outline">Jalankan validasi massal</button></form>
                <a class="btn-outline" href="{{ route('app.verifikasi-kabupaten.temuan', $program->value) }}">Temuan duplikasi</a>
                @if (! $daftar?->terkunci)
                    <form method="post" action="{{ route('app.verifikasi-kabupaten.kunci', $program->value) }}">@csrf<button class="btn-primary" data-konfirmasi="Kunci daftar nominatif? Usulan tidak dapat diubah setelahnya.">Kunci daftar nominatif</button></form>
                @endif
            </div>
            @if ($daftar?->terkunci)
                <p class="mt-4"><a class="btn-outline" href="{{ route('app.sk', $program->value) }}">Draf SK</a></p>
                <form method="post" action="{{ route('app.verifikasi-kabupaten.buka-kunci', $program->value) }}" class="mt-4 space-y-3">
                    @csrf
                    <label class="block"><span class="font-semibold">Alasan membuka kunci</span><textarea name="alasan" rows="2" maxlength="1000" required class="mt-1 block kendali w-full"></textarea></label>
                    <button class="btn-outline" data-konfirmasi="Buka kunci daftar nominatif?">Buka kunci</button>
                </form>
            @endif
        </div>
    </section>
    @endif
</div>
@endsection
