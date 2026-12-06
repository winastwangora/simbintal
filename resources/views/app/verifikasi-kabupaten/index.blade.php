@extends('app.layouts.app')

@section('title', 'Validasi kabupaten | SIMBINTAL')

@section('content')
<x-status-sesi />
<x-app.kepala judul="Validasi kabupaten" ikon="shield-check" :jejak="[['Validasi kabupaten', null]]"
    :sub="'Usulan lintas kecamatan'.($tahun ? ' pada tahun anggaran '.$tahun->tahun : '').'.'">
    <x-slot:aksi>
        @foreach (\App\Modules\Wilayah\Enums\ProgramInsentif::cases() as $p)
            <a href="{{ route('app.verifikasi-kabupaten.nominatif', $p->value) }}" class="btn-outline min-h-11 px-4 py-2 text-[0.95rem]"><x-heroicon-o-queue-list class="size-5" aria-hidden="true" />Daftar nominatif: {{ $p->label() }}</a>
        @endforeach
    </x-slot:aksi>
</x-app.kepala>

<x-app.saring :pilihan="collect($pilihan)->map(fn ($s) => [$s->label(), route('app.verifikasi-kabupaten', ['status' => $s->value]), $s === $status])->all()" />

@if ($daftar->isEmpty())
    <x-app.kosong class="mt-6" ikon="inbox" judul="Tidak ada usulan dengan status ini">Pilih status lain pada saringan di atas.</x-app.kosong>
@else
    @php($bisaMassal = ! $mui && $status === \App\Modules\Usulan\Enums\StatusUsulan::DirekomendasikanKecamatan)
    <form method="post" action="{{ route('app.verifikasi-kabupaten.massal') }}" class="mt-6">
        @csrf
        <div class="panel">
            <div class="tabel-bungkus rounded-none border-0" role="region" tabindex="0" aria-label="Daftar usulan">
                <table class="tabel-data">
                    <caption>Daftar usulan kabupaten</caption>
                    <thead><tr>@if ($bisaMassal)<th scope="col" class="w-12"><span class="sr-only">Pilih</span></th>@endif<th scope="col">Pemohon</th><th scope="col" class="hidden md:table-cell">Wilayah</th><th scope="col" class="hidden lg:table-cell">Program</th><th scope="col" class="hidden xl:table-cell">NIK</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @foreach ($daftar as $u)
                            <tr>
                                @if ($bisaMassal)<td><label class="inline-flex min-h-11 min-w-11 items-center justify-center"><span class="sr-only">Pilih {{ $u->pemohon->pengguna->name }}</span><input type="checkbox" name="ulid[]" value="{{ $u->ulid }}" class="size-5 accent-brand-700"></label></td>@endif
                                <th scope="row">
                                    <a href="{{ route('app.verifikasi-kabupaten.tampil', $u->ulid) }}">{{ $u->pemohon->pengguna->name }}</a>
                                    <span class="block text-sm font-normal text-muted md:hidden">{{ $u->desaKelurahan->nama }}, Kec. {{ $u->desaKelurahan->kecamatan->nama }}</span>
                                </th>
                                <td class="hidden md:table-cell">{{ $u->desaKelurahan->nama }}<span class="block text-sm text-muted">Kec. {{ $u->desaKelurahan->kecamatan->nama }}</span></td>
                                <td class="hidden lg:table-cell">{{ $u->program->label() }}</td>
                                <td class="hidden font-mono text-sm xl:table-cell">{{ $u->pemohon->nikTersamar() }}</td>
                                <td><x-app.lencana :status="$u->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @if ($bisaMassal)<button class="btn-primary mt-4" onclick="return confirm('Validasi usulan yang dipilih?')"><x-heroicon-o-check-badge class="size-5" aria-hidden="true" />Validasi usulan terpilih</button>@endif
    </form>
    <div class="mt-6">{{ $daftar->links() }}</div>
@endif
@endsection
