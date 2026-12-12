@extends('app.layouts.app')

@section('title', 'Laporan | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala judul="Laporan" ikon="chart-bar" :jejak="[['Laporan', null]]" :sub="'Tahun anggaran '.($tahun?->tahun ?? '-').'. Data dibatasi sesuai wilayah Anda.'" />

<form method="get" class="panel mb-6 flex flex-wrap items-end gap-3 p-5">
    <div>
        <label for="saring-tahun" class="label-isian">Tahun anggaran</label>
        <select id="saring-tahun" name="tahun_anggaran" class="kendali">
            @foreach ($daftarTahun as $t)<option value="{{ $t->id }}" @selected($tahun?->is($t))>{{ $t->tahun }}{{ $t->aktif ? ' (aktif)' : '' }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="saring-program" class="label-isian">Program</label>
        <select id="saring-program" name="program" class="kendali">
            <option value="">Semua program</option>
            @foreach (\App\Modules\Wilayah\Enums\ProgramInsentif::cases() as $p)<option value="{{ $p->value }}" @selected($program === $p)>{{ $p->label() }}</option>@endforeach
        </select>
    </div>
    <button class="btn-outline min-h-11 px-4 py-2 text-[0.95rem]"><x-heroicon-o-funnel class="size-5" aria-hidden="true" />Terapkan</button>
</form>

@if ($rekap)
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-app.stat label="Total usulan" :nilai="number_format($rekap['total'], 0, ',', '.')" ikon="document-duplicate" nada="merek" />
        <x-app.stat label="Status berbeda" :nilai="count($rekap['status'])" ikon="flag" nada="proses" />
        <x-app.stat label="Kecamatan" :nilai="count($rekap['kecamatan'])" ikon="map-pin" nada="sukses" />
    </div>
    <p class="sr-only">Total usulan: {{ number_format($rekap['total'], 0, ',', '.') }}</p>
    @include('app.laporan._rekap')

    @if ($ekspor)
        <x-app.panel judul="Ekspor" ikon="arrow-down-tray" id="j-ekspor" class="mt-6">
            <p class="text-sm text-muted">Berisi NIK tersamar; alamat, rekening, dan NPWP tidak diekspor. Ekspor di atas 5.000 baris diproses di latar belakang.</p>
            <form method="post" action="{{ route('app.laporan.ekspor') }}" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="program" value="{{ $program?->value }}">
                <input type="hidden" name="tahun_anggaran" value="{{ $tahun?->id }}">
                <div>
                    <label for="format-ekspor" class="label-isian">Format</label>
                    <select id="format-ekspor" name="format" class="kendali"><option value="xlsx">XLSX</option><option value="csv">CSV</option></select>
                </div>
                <button class="btn-primary min-h-11 px-4 py-2 text-[0.95rem]"><x-heroicon-o-document-arrow-down class="size-5" aria-hidden="true" />Buat ekspor</button>
            </form>
            @if (count($riwayat))
                <div class="tabel-bungkus mt-5" role="region" tabindex="0" aria-label="Riwayat ekspor">
                    <table class="tabel-data">
                        <caption>Riwayat ekspor</caption>
                        <thead><tr><th scope="col">No.</th><th scope="col">Format</th><th scope="col">Status</th><th scope="col" class="text-right">Baris</th><th scope="col"><span class="sr-only">Tindakan</span></th></tr></thead>
                        <tbody>
                            @foreach ($riwayat as $r)
                                <tr>
                                    <th scope="row">#{{ $r['model']->id }}</th>
                                    <td>{{ strtoupper($r['model']->format) }}</td>
                                    <td>{{ $r['model']->status }}@if ($r['model']->pesan_galat)<span class="block text-sm text-red-800" role="alert">{{ $r['model']->pesan_galat }}</span>@endif</td>
                                    <td class="text-right tabular-nums">{{ $r['model']->jumlah ?? '-' }}</td>
                                    <td>@if ($r['url'])<a href="{{ $r['url'] }}" class="inline-flex min-h-11 items-center gap-1"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />Unduh</a>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-app.panel>
    @endif
@else
    <x-app.kosong ikon="calendar" judul="Belum ada tahun anggaran aktif" />
@endif
@endsection
