@extends('app.layouts.app')

@section('title', 'Verifikasi akun pemohon | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala judul="Verifikasi akun pemohon" ikon="identification" :jejak="[['Verifikasi akun pemohon', null]]" sub="Akun pemohon yang berdomisili di desa/kelurahan Anda." />

<x-app.saring :pilihan="collect($pilihan)->map(fn ($s) => [$s->label(), route('app.verifikasi-akun', ['status' => $s->value]), $s->value === $status])->all()" />

@if ($daftar->isEmpty())
    <x-app.kosong class="mt-6" ikon="user-group" judul="Tidak ada akun dengan status ini">Pilih status lain pada saringan di atas.</x-app.kosong>
@else
    <div class="panel mt-6">
        <div class="tabel-bungkus rounded-none border-0" role="region" tabindex="0" aria-label="Daftar akun">
            <table class="tabel-data">
                <caption>Daftar akun pemohon</caption>
                <thead><tr><th scope="col">Nama</th><th scope="col" class="hidden md:table-cell">Desa/kelurahan</th><th scope="col" class="hidden md:table-cell">Program</th><th scope="col" class="hidden lg:table-cell">Mendaftar</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach ($daftar as $p)
                        <tr>
                            <th scope="row">
                                <a href="{{ route('app.verifikasi-akun.tampil', $p->ulid) }}">{{ $p->pengguna->name }}</a>
                                <span class="block font-mono text-sm font-normal text-muted">NIK {{ $p->nikTersamar() }}</span>
                            </th>
                            <td class="hidden md:table-cell">{{ $p->desaKelurahan->nama }}</td>
                            <td class="hidden md:table-cell">{{ $p->program->label() }}</td>
                            <td class="hidden text-sm lg:table-cell"><time datetime="{{ $p->created_at?->toIso8601String() }}">{{ $p->created_at?->translatedFormat('j F Y H:i') }}</time></td>
                            <td><x-app.lencana :status="$p->pengguna->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-6">{{ $daftar->links() }}</div>
@endif
@endsection
