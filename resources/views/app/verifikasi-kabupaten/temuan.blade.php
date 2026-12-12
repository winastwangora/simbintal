@extends('app.layouts.app')

@section('title', 'Temuan duplikasi | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala ikon="document-duplicate" :jejak="[['Validasi kabupaten', route('app.verifikasi-kabupaten')], ['Daftar nominatif', route('app.verifikasi-kabupaten.nominatif', $program->value)], ['Temuan duplikasi', null]]">
    <x-slot:judul>Temuan duplikasi: {{ $program->label() }}</x-slot:judul>
    <x-slot:sub>Tahun anggaran {{ $tahun->tahun }}. Pemeriksaan massal terakhir: {{ $daftar?->validasi_massal_pada?->translatedFormat('j F Y H:i') ?? 'belum pernah' }}.@if ($progres) Progres: {{ $progres['selesai'] }}/{{ $progres['total'] }} ({{ $progres['status'] }}).@endif</x-slot:sub>
</x-app.kepala>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-app.stat label="Usulan di tahap kabupaten" :nilai="number_format($diperiksa, 0, ',', '.')" ikon="document-text" nada="merek" />
    <x-app.stat label="Temuan terbuka" :nilai="$temuan->count()" ikon="exclamation-triangle" nada="peringatan" />
    <x-app.stat label="Dalam klarifikasi" :nilai="$klarifikasi" ikon="chat-bubble-left-right" nada="proses" />
</div>
<p class="mb-6 text-muted">Daftar nominatif hanya dapat dikunci bila tidak ada temuan berstatus blokir ({{ $blokir }} saat ini). Temuan bertanda tetap ditinjau sebelum dikunci. Jalankan ulang pemeriksaan dari halaman daftar nominatif setelah menindaklanjuti temuan.</p>

<section class="panel" aria-labelledby="judul-temuan">
    <div class="panel-kepala"><h2 id="judul-temuan" class="font-display text-lg font-semibold text-brand-900">Temuan</h2></div>
    <div class="panel-isi">
    @if ($temuan->isEmpty())
        <x-app.kosong ikon="check-circle" judul="Tidak ada temuan terbuka" />
    @else
        <div class="tabel-bungkus" role="region" tabindex="0" aria-label="Daftar temuan">
        <table class="tabel-data">
            <caption>Temuan pemeriksaan massal</caption>
            <thead><tr><th scope="col">Jenis temuan</th><th scope="col">Identitas</th><th scope="col">Usulan</th><th scope="col">Pembanding</th><th scope="col">Tindakan</th></tr></thead>
            <tbody>
            @foreach ($temuan as $t)
                <tr>
                    <td><span class="lencana {{ $t['hasil']->value === 'diblokir' ? 'lencana-bahaya' : 'lencana-peringatan' }}">{{ $t['jenis'] }}</span><span class="sr-only"> ({{ $t['hasil']->label() }})</span></td>
                    <td>{{ $t['identitas'] }}</td>
                    <td><a class="font-semibold text-brand-700 underline underline-offset-2" href="{{ route('app.verifikasi-kabupaten.tampil', $t['usulan']->ulid) }}">{{ $t['usulan']->desaKelurahan->kecamatan->nama }} / {{ $t['usulan']->desaKelurahan->nama }}</a><br><span class="text-sm text-muted">{{ $t['usulan']->status->label() }}</span></td>
                    <td>
                        @if ($t['keterangan']){{ $t['keterangan'] }}@endif
                        @foreach ($t['pembanding'] as $b)
                            <span class="block">{{ $b->desaKelurahan->kecamatan->nama }} / {{ $b->desaKelurahan->nama }} ({{ $b->program->label() }}, {{ $b->status->label() }})</span>
                        @endforeach
                        @if (! $t['keterangan'] && $t['pembanding']->isEmpty())<span class="text-muted">{{ $t['pesan'] }}</span>@endif
                    </td>
                    <td>
                        @if ($admin)
                            <details>
                                <summary class="cursor-pointer font-semibold text-brand-700">Gugurkan atau klarifikasi</summary>
                                <form method="post" action="{{ route('app.verifikasi-kabupaten.gugurkan', $t['usulan']->ulid) }}" class="mt-2 space-y-2">
                                    @csrf
                                    <label class="block text-sm"><span class="font-semibold">Alasan menggugurkan</span><textarea name="alasan" rows="2" maxlength="1000" required class="kendali mt-1 block w-full"></textarea></label>
                                    <button class="btn-outline min-h-11 px-3 py-1.5 text-sm">Gugurkan</button>
                                </form>
                                <form method="post" action="{{ route('app.verifikasi-kabupaten.klarifikasi', $t['usulan']->ulid) }}" class="mt-3 space-y-2">
                                    @csrf
                                    <label class="block text-sm"><span class="font-semibold">Catatan klarifikasi ke kecamatan</span><textarea name="catatan" rows="2" maxlength="1000" required class="kendali mt-1 block w-full"></textarea></label>
                                    <button class="btn-outline min-h-11 px-3 py-1.5 text-sm">Minta klarifikasi</button>
                                </form>
                            </details>
                        @else
                            <span class="text-muted">Hanya Tim Verifikator Kesra</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    @endif
    </div>
</section>
@endsection
