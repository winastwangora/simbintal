@extends('app.layouts.app')

@section('title', 'Verifikasi kecamatan | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala judul="Verifikasi kecamatan" ikon="building-office-2" :jejak="[['Verifikasi kecamatan', null]]"
    :sub="'Usulan yang masuk ke kecamatan Anda'.($tahun ? ' pada tahun anggaran '.$tahun->tahun : '').'.'">
    @if ($peran === 'kasi_kecamatan')
        <x-slot:aksi>
            @foreach (\App\Modules\Wilayah\Enums\ProgramInsentif::cases() as $p)
                <a href="{{ route('app.verifikasi-kecamatan.rekap', $p->value) }}" class="btn-outline min-h-11 px-4 py-2 text-[0.95rem]"><x-heroicon-o-document-chart-bar class="size-5" aria-hidden="true" />Rekap dan Berita Acara: {{ $p->label() }}</a>
            @endforeach
        </x-slot:aksi>
    @endif
</x-app.kepala>

<x-app.saring :pilihan="collect($pilihan)->map(fn ($s) => [$s->label(), route('app.verifikasi-kecamatan', ['status' => $s->value]), $s === $status])->all()" />

@if ($daftar->isEmpty())
    <x-app.kosong class="mt-6" ikon="inbox" judul="Tidak ada usulan dengan status ini">Pilih status lain pada saringan di atas.</x-app.kosong>
@else
    <div class="panel mt-6">
        <div class="tabel-bungkus rounded-none border-0" role="region" tabindex="0" aria-label="Daftar usulan">
            <table class="tabel-data">
                <caption>Daftar usulan kecamatan</caption>
                <thead><tr><th scope="col">Pemohon</th><th scope="col" class="hidden md:table-cell">Desa/kelurahan</th><th scope="col" class="hidden md:table-cell">Program</th><th scope="col" class="hidden lg:table-cell">NIK</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach ($daftar as $u)
                        <tr>
                            <th scope="row">
                                <a href="{{ route('app.verifikasi-kecamatan.tampil', $u->ulid) }}">{{ $u->pemohon->pengguna->name }}</a>
                                <span class="block text-sm font-normal text-muted md:hidden">{{ $u->desaKelurahan->nama }} &middot; {{ $u->program->label() }}</span>
                            </th>
                            <td class="hidden md:table-cell">{{ $u->desaKelurahan->nama }}</td>
                            <td class="hidden md:table-cell">{{ $u->program->label() }}</td>
                            <td class="hidden font-mono text-sm lg:table-cell">{{ $u->pemohon->nikTersamar() }}</td>
                            <td><x-app.lencana :status="$u->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-6">{{ $daftar->links() }}</div>
@endif
@endsection
