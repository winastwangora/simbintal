@extends('app.layouts.app')

@section('title', 'Dasbor pimpinan | SIMBINTAL')

@section('content')
<x-app.kepala judul="Dasbor pimpinan" ikon="presentation-chart-line" :jejak="[['Dasbor pimpinan', null]]" :sub="'Tahun anggaran '.($tahun?->tahun ?? '-').'. Ringkasan seluruh kabupaten.'" />
@if ($daftarTahun->count() > 1)
<form method="get" class="panel mb-6 flex flex-wrap items-end gap-3 p-5">
    <div>
        <label for="saring-tahun" class="label-isian">Tahun anggaran</label>
        <select id="saring-tahun" name="tahun_anggaran" class="kendali">
            @foreach ($daftarTahun as $t)<option value="{{ $t->id }}" @selected($tahun?->is($t))>{{ $t->tahun }}{{ $t->aktif ? ' (aktif)' : '' }}</option>@endforeach
        </select>
    </div>
    <button class="btn-outline min-h-11 px-4 py-2 text-[0.95rem]"><x-heroicon-o-funnel class="size-5" aria-hidden="true" />Terapkan</button>
</form>
@endif
@if ($rekap)
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-app.stat label="Total usulan" :nilai="number_format($rekap['total'], 0, ',', '.')" ikon="document-duplicate" nada="merek" />
        <x-app.stat label="Program" :nilai="count($rekap['program'])" ikon="squares-2x2" nada="proses" />
        <x-app.stat label="Kecamatan pengusul" :nilai="count($rekap['kecamatan'])" ikon="map-pin" nada="sukses" />
    </div>
    @include('app.laporan._rekap')
@else
    <x-app.kosong ikon="calendar" judul="Belum ada tahun anggaran aktif" />
@endif
@endsection
