@foreach (['status' => 'Per status', 'program' => 'Per program', 'kecamatan' => 'Per kecamatan'] as $kunci => $judul)
    <section class="kartu p-5 sm:p-6" aria-labelledby="j-{{ $kunci }}">
        <h2 id="j-{{ $kunci }}" class="font-display text-lg font-bold text-brand-900">{{ $judul }}</h2>
        <table class="mt-3 w-full text-left">
            <caption class="sr-only">Jumlah usulan {{ strtolower($judul) }}</caption>
            <thead><tr><th scope="col" class="py-1">Kelompok</th><th scope="col" class="py-1 text-right">Jumlah</th></tr></thead>
            <tbody>
                @forelse ($rekap[$kunci] as $nama => $n)
                    <tr class="border-t"><th scope="row" class="py-1 font-normal">{{ $nama }}</th><td class="py-1 text-right">{{ number_format($n, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="2" class="py-2 text-muted">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endforeach
