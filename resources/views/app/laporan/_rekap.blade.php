@foreach (['status' => 'Per status', 'program' => 'Per program', 'kecamatan' => 'Per kecamatan'] as $kunci => $judul)
    <section class="kartu p-5 sm:p-6" aria-labelledby="j-{{ $kunci }}">
        <h2 id="j-{{ $kunci }}" class="font-display text-lg font-bold text-brand-900">{{ $judul }}</h2>
        <div class="tabel-bungkus mt-4" role="region" tabindex="0" aria-labelledby="j-{{ $kunci }}"><table class="tabel-data">
            <caption class="sr-only">Jumlah usulan {{ strtolower($judul) }}</caption>
            <thead><tr><th scope="col">Kelompok</th><th scope="col" class="text-right">Jumlah</th></tr></thead>
            <tbody>
                @forelse ($rekap[$kunci] as $nama => $n)
                    <tr><th scope="row">{{ $nama }}</th><td class="text-right tabular-nums">{{ number_format($n, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="2" class="text-muted">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
@endforeach
