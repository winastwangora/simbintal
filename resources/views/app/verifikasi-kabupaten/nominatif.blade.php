@extends('app.layouts.app')

@section('title', 'Daftar nominatif | SIMBINTAL')

@section('content')
<x-status-sesi />
<nav aria-label="Remah roti" class="mb-2 text-sm"><a href="{{ route('app.verifikasi-kabupaten') }}" class="inline-flex min-h-11 items-center text-muted hover:text-brand-800 hover:underline">Validasi kabupaten</a></nav>
<h1 class="judul-bagian">Daftar nominatif: {{ $program->label() }}</h1>
<p class="mt-1 text-muted">Tahun anggaran {{ $tahun->tahun }}. {{ $disetujui }} usulan disetujui MUI Kabupaten; {{ $nominatif }} sudah masuk nominatif.</p>

<div class="mt-6 space-y-6">
    <section class="kartu p-5 sm:p-6" aria-labelledby="judul-status">
        <h2 id="judul-status" class="font-display text-lg font-bold text-brand-900">Status</h2>
        @if ($daftar?->terkunci)
            <p class="mt-2 font-semibold text-brand-900" role="status">Terkunci pada {{ $daftar->dikunci_pada?->translatedFormat('j F Y H:i') }}.</p>
        @else
            <p class="mt-2 text-muted">Belum dikunci.</p>
        @endif
        <p class="mt-1 text-sm text-muted">Validasi massal terakhir: {{ $daftar?->validasi_massal_pada?->translatedFormat('j F Y H:i') ?? 'belum pernah' }}.@if ($progres) Progres: {{ $progres['selesai'] }}/{{ $progres['total'] }} ({{ $progres['status'] }}).@endif</p>
    </section>

    @if ($admin)
        <section class="kartu p-5 sm:p-6" aria-labelledby="judul-aksi">
            <h2 id="judul-aksi" class="font-display text-lg font-bold text-brand-900">Tindakan</h2>
            <div class="mt-3 flex flex-wrap gap-3">
                <form method="post" action="{{ route('app.verifikasi-kabupaten.validasi-massal', $program->value) }}">@csrf<button class="btn-outline">Jalankan validasi massal</button></form>
                @if (! $daftar?->terkunci)
                    <form method="post" action="{{ route('app.verifikasi-kabupaten.kunci', $program->value) }}">@csrf<button class="btn-primary" onclick="return confirm('Kunci daftar nominatif? Usulan tidak dapat diubah setelahnya.')">Kunci daftar nominatif</button></form>
                @endif
            </div>
            @if ($daftar?->terkunci)
                <p class="mt-4"><a class="btn-outline" href="{{ route('app.sk', $program->value) }}">Draf SK</a></p>
                <form method="post" action="{{ route('app.verifikasi-kabupaten.buka-kunci', $program->value) }}" class="mt-4 space-y-3">
                    @csrf
                    <label class="block"><span class="font-semibold">Alasan membuka kunci</span><textarea name="alasan" rows="2" maxlength="1000" required class="mt-1 w-full rounded-lg border-2 border-gray-500 p-2"></textarea></label>
                    <button class="btn-outline" onclick="return confirm('Buka kunci daftar nominatif?')">Buka kunci</button>
                </form>
            @endif
        </section>
    @endif
</div>
@endsection
