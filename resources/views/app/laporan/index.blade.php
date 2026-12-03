@extends('app.layouts.app')

@section('title', 'Laporan | SIMBINTAL')

@section('content')
<x-status-sesi />
<h1 class="judul-bagian">Laporan</h1>
<p class="mt-1 text-muted">Tahun anggaran {{ $tahun?->tahun ?? '-' }}. Data dibatasi sesuai wilayah Anda.</p>

<form method="get" class="mt-4 flex flex-wrap items-end gap-3">
    <label class="block"><span class="font-semibold">Program</span>
        <select name="program" class="mt-1 block rounded-lg border-2 border-gray-500 p-2">
            <option value="">Semua</option>
            @foreach (\App\Modules\Wilayah\Enums\ProgramInsentif::cases() as $p)<option value="{{ $p->value }}" @selected($program === $p)>{{ $p->label() }}</option>@endforeach
        </select>
    </label>
    <button class="btn-outline">Terapkan</button>
</form>

@if ($rekap)
    <p class="mt-4 font-semibold text-brand-900">Total usulan: {{ number_format($rekap['total'], 0, ',', '.') }}</p>
    <div class="mt-4 space-y-6">
        @include('app.laporan._rekap')

        @if ($ekspor)
            <section class="kartu p-5 sm:p-6" aria-labelledby="j-ekspor">
                <h2 id="j-ekspor" class="font-display text-lg font-bold text-brand-900">Ekspor</h2>
                <p class="mt-1 text-sm text-muted">Berisi NIK tersamar; alamat, rekening, dan NPWP tidak diekspor. Ekspor di atas 5.000 baris diproses di latar belakang.</p>
                <form method="post" action="{{ route('app.laporan.ekspor') }}" class="mt-3 flex flex-wrap items-end gap-3">
                    @csrf
                    <input type="hidden" name="program" value="{{ $program?->value }}">
                    <label class="block"><span class="font-semibold">Format</span><select name="format" class="mt-1 block rounded-lg border-2 border-gray-500 p-2"><option value="xlsx">XLSX</option><option value="csv">CSV</option></select></label>
                    <button class="btn-primary">Buat ekspor</button>
                </form>
                <ul class="mt-3 text-sm">
                    @foreach ($riwayat as $r)
                        <li class="border-t py-1">#{{ $r['model']->id }} · {{ strtoupper($r['model']->format) }} · {{ $r['model']->status }}@if ($r['model']->jumlah !== null) · {{ $r['model']->jumlah }} baris @endif
                            @if ($r['url'])· <a class="underline" href="{{ $r['url'] }}">Unduh</a>@endif
                            @if ($r['model']->pesan_galat)<span class="text-red-800" role="alert">{{ $r['model']->pesan_galat }}</span>@endif</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@else
    <p class="mt-4 text-muted">Belum ada tahun anggaran aktif.</p>
@endif
@endsection
