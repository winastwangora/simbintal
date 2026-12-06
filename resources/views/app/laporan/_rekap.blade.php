@php($ikonRekap = ['status' => 'flag', 'program' => 'squares-2x2', 'kecamatan' => 'map-pin'])
<div class="grid gap-6 lg:grid-cols-2">
@foreach (['status' => 'Per status', 'program' => 'Per program', 'kecamatan' => 'Per kecamatan'] as $kunci => $judul)
    @php($maks = max(1, ...array_values($rekap[$kunci] ?: [0])))
    <x-app.panel :judul="$judul" :ikon="$ikonRekap[$kunci]" :id="'j-'.$kunci" @class(['lg:col-span-2' => $kunci === 'status'])>
        <div class="tabel-bungkus" role="region" tabindex="0" aria-labelledby="j-{{ $kunci }}">
            <table class="tabel-data">
                <caption>Jumlah usulan {{ strtolower($judul) }}</caption>
                <thead><tr><th scope="col">Kelompok</th><th scope="col" class="hidden w-2/5 sm:table-cell"><span class="sr-only">Proporsi</span></th><th scope="col" class="text-right">Jumlah</th></tr></thead>
                <tbody>
                    @forelse ($rekap[$kunci] as $nama => $n)
                        <tr>
                            <th scope="row">{{ $nama }}</th>
                            <td class="hidden sm:table-cell"><div class="batang" aria-hidden="true"><span style="width: {{ round($n / $maks * 100) }}%"></span></div></td>
                            <td class="text-right font-semibold tabular-nums">{{ number_format($n, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-app.panel>
@endforeach
</div>
