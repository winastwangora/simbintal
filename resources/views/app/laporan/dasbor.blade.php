@extends('app.layouts.app')

@section('title', 'Dasbor pimpinan | SIMBINTAL')

@section('content')
<h1 class="judul-bagian">Dasbor pimpinan</h1>
<p class="mt-1 text-muted">Tahun anggaran {{ $tahun?->tahun ?? '-' }}. Ringkasan seluruh kabupaten.</p>
@if ($rekap)
    <p class="mt-4 font-display text-3xl font-bold text-brand-900">{{ number_format($rekap['total'], 0, ',', '.') }} <span class="text-base font-normal text-muted">usulan</span></p>
    <div class="mt-4 space-y-6">@include('app.laporan._rekap')</div>
@else
    <p class="mt-4 text-muted">Belum ada tahun anggaran aktif.</p>
@endif
@endsection
