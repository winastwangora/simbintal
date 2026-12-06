@extends('app.layouts.app')

@section('title', 'Verifikasi desa/kelurahan | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala judul="Verifikasi desa/kelurahan" ikon="clipboard-document-check" :jejak="[['Verifikasi desa/kelurahan', null]]"
    :sub="'Usulan yang masuk ke desa/kelurahan Anda'.($tahun ? ' pada tahun anggaran '.$tahun->tahun : '').'.'" />

<section class="grid gap-4 md:grid-cols-2" aria-label="Kuota per program">
    @foreach ($ringkasan as $r)
        @php
            $terpilih = $r['kuota']?->terpilih ?? 0;
            $jumlah = $r['kuota']?->jumlah;
            $persen = $jumlah ? min(100, (int) round($terpilih / max(1, $jumlah) * 100)) : 0;
        @endphp
        <article class="panel">
            <div class="panel-isi">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h2 class="font-display text-lg font-semibold text-brand-900">{{ $r['program']->label() }}</h2>
                    @if ($r['surat']?->diajukan_pada)
                        <x-app.lencana nada="sukses" ikon="check-circle" label="Sudah diajukan" />
                    @else
                        <x-app.lencana nada="netral" ikon="clock" label="Belum diajukan" />
                    @endif
                </div>
                <p class="mt-3 font-display text-3xl font-bold text-brand-900 tabular-nums" aria-label="Terpilih dari kuota">{{ $terpilih }} / {{ $r['kuota'] === null ? 'belum ditetapkan' : ($jumlah ?? 'tanpa batas') }}</p>
                <p class="text-sm text-muted">usulan terpilih dari kuota</p>
                @if ($jumlah)<div class="batang mt-3" aria-hidden="true"><span style="width: {{ $persen }}%"></span></div>@endif
                <a href="{{ route('app.verifikasi-desa.surat', $r['program']->value) }}" class="btn-outline mt-4 min-h-11 px-4 py-2 text-[0.95rem]"><x-heroicon-o-envelope class="size-5" aria-hidden="true" />Surat pengantar dan pengajuan</a>
            </div>
        </article>
    @endforeach
</section>

<x-app.saring class="mt-8" :pilihan="array_merge([['Semua', route('app.verifikasi-desa'), ! $status]], collect($statusOpsi)->map(fn ($s) => [$s->label(), route('app.verifikasi-desa', ['status' => $s->value]), $status === $s])->all())" />

@if ($daftar->isEmpty())
    <x-app.kosong class="mt-6" ikon="inbox" judul="Belum ada usulan">Usulan dari pemohon di desa/kelurahan Anda akan tampil di sini.</x-app.kosong>
@else
    <div class="panel mt-6">
        <div class="tabel-bungkus rounded-none border-0" role="region" tabindex="0" aria-label="Daftar usulan">
            <table class="tabel-data">
                <caption>Daftar usulan desa/kelurahan</caption>
                <thead><tr><th scope="col">Pemohon</th><th scope="col" class="hidden md:table-cell">Program</th><th scope="col" class="hidden lg:table-cell">NIK</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach ($daftar as $u)
                        <tr>
                            <th scope="row">
                                <a href="{{ route('app.verifikasi-desa.tampil', $u->ulid) }}">{{ $u->pemohon->pengguna->name }}</a>
                                <span class="block text-sm font-normal text-muted md:hidden">{{ $u->program->label() }}</span>
                            </th>
                            <td class="hidden md:table-cell">{{ $u->program->label() }}</td>
                            <td class="hidden font-mono text-sm lg:table-cell">{{ $u->pemohon->nikTersamar() }}</td>
                            <td><span class="flex flex-wrap gap-1.5">@if ($u->terpilih_desa)<x-app.lencana nada="merek" ikon="star" label="Terpilih" />@endif<x-app.lencana :status="$u->status" /></span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-6">{{ $daftar->links() }}</div>
@endif
@endsection
