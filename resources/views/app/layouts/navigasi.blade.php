@php
    /** @var \App\Models\User $u */
    $u = auth()->user();
    $belumBaca ??= $u->unreadNotifications()->count();
    $item = function (string $teks, string $route, string $ikon, string $pola, ?int $jumlah = null) {
        return compact('teks', 'route', 'ikon', 'pola', 'jumlah');
    };
    $grup = array_filter([
        'Utama' => array_filter([
            $item('Beranda', 'app.beranda', 'home', 'app.beranda'),
            $u->can('buat-usulan') ? $item('Usulan saya', 'app.usulan', 'document-text', 'app.usulan*') : null,
            $item('Pemberitahuan', 'app.notifikasi', 'bell', 'app.notifikasi*', $belumBaca ?: null),
        ]),
        'Verifikasi' => array_filter([
            $u->can('verifikasi-akun-pemohon') ? $item('Akun pemohon', 'app.verifikasi-akun', 'identification', 'app.verifikasi-akun*') : null,
            $u->can('verifikasi-desa') ? $item('Usulan desa/kelurahan', 'app.verifikasi-desa', 'clipboard-document-check', 'app.verifikasi-desa*') : null,
            $u->hasAnyRole(['kasi_kecamatan', 'camat', 'mui_kecamatan']) ? $item('Verifikasi kecamatan', 'app.verifikasi-kecamatan', 'building-office-2', 'app.verifikasi-kecamatan*') : null,
            $u->hasAnyRole(['admin_kesra', 'mui_kabupaten']) ? $item('Validasi kabupaten', 'app.verifikasi-kabupaten', 'shield-check', 'app.verifikasi-kabupaten*') : null,
            $u->hasRole('admin_kesra') ? $item('Surat keputusan', 'app.sk', 'document-check', 'app.sk*') : null,
        ]),
        'Pemantauan' => array_filter([
            $u->can('lihat-laporan') ? $item('Laporan', 'app.laporan', 'chart-bar', 'app.laporan*') : null,
            $u->can('lihat-dasbor-pimpinan') ? $item('Dasbor pimpinan', 'app.dasbor', 'presentation-chart-line', 'app.dasbor') : null,
        ]),
        'Akun' => [
            $item('Ubah kata sandi', 'app.akun.sandi', 'key', 'app.akun.sandi'),
        ],
    ]);
@endphp
<nav aria-label="Menu aplikasi" class="space-y-1 px-3 pb-6">
    @foreach ($grup as $judul => $daftar)
        <p class="nav-judul" aria-hidden="true">{{ $judul }}</p>
        <ul class="space-y-1" aria-label="{{ $judul }}">
            @foreach ($daftar as $i)
                @php($aktif = request()->routeIs($i['pola']))
                <li>
                    <a href="{{ $i['route'] === 'app.sk' ? route('app.sk', \App\Modules\Wilayah\Enums\ProgramInsentif::GuruNgaji->value) : route($i['route']) }}" class="nav-item" @if ($aktif) aria-current="page" @endif>
                        @svg('heroicon-o-'.$i['ikon'], 'size-5 shrink-0', ['aria-hidden' => 'true'])
                        <span>{{ $i['teks'] }}</span>
                        @if ($i['jumlah'])<span class="nav-jumlah"><span class="sr-only">, </span>{{ $i['jumlah'] > 99 ? '99+' : $i['jumlah'] }}<span class="sr-only"> belum dibaca</span></span>@endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endforeach
    @if ($u->hasRole('admin_kesra'))
        <p class="nav-judul" aria-hidden="true">Administrasi</p>
        <ul class="space-y-1" aria-label="Administrasi">
            <li><a href="{{ url('/admin') }}" class="nav-item"><x-heroicon-o-cog-6-tooth class="size-5 shrink-0" aria-hidden="true" /><span>Panel administrasi</span><x-heroicon-m-arrow-up-right class="ml-auto size-4 opacity-70" aria-hidden="true" /></a></li>
        </ul>
    @endif
</nav>
