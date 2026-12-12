@extends('app.layouts.app')

@section('title', 'Beranda | SIMBINTAL')

@php
    use App\Modules\Akun\Enums\StatusAkun;
    use App\Modules\Usulan\Enums\StatusUsulan;

    $label = [
        'pemohon' => 'Pemohon', 'operator_desa' => 'Operator Desa/Kelurahan', 'kasi_kecamatan' => 'Kasi PMD Kecamatan', 'camat' => 'Camat',
        'mui_kecamatan' => 'Ketua MUI Kecamatan', 'admin_kesra' => 'Admin Kesra / Tim Verifikator', 'mui_kabupaten' => 'MUI Kabupaten', 'pimpinan' => 'Pimpinan',
    ][$peran] ?? $peran;

    $jam = (int) now()->format('G');
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));

    // Tahap utama untuk progres pemohon.
    $tahap = [
        [StatusUsulan::Dikirim, 'Dikirim'],
        [StatusUsulan::DiajukanDesa, 'Desa/kelurahan'],
        [StatusUsulan::DiverifikasiKecamatan, 'Verifikasi kecamatan'],
        [StatusUsulan::DirekomendasikanKecamatan, 'Rekomendasi camat'],
        [StatusUsulan::DivalidasiKesra, 'Validasi Kesra'],
        [StatusUsulan::DisetujuiMuiKabupaten, 'Persetujuan MUI'],
        [StatusUsulan::Nominatif, 'Nominatif'],
        [StatusUsulan::SkDitetapkan, 'SK ditetapkan'],
    ];
    $posisi = $usulan ? collect($tahap)->search(fn ($t) => $t[0] === $usulan->status) : false;

    $pintasan = array_filter([
        $user->can('buat-usulan') ? ['Usulan saya', 'Isi data, unggah berkas, kirim, dan pantau status', route('app.usulan'), 'document-text'] : null,
        $user->can('verifikasi-akun-pemohon') ? ['Verifikasi akun pemohon', $menunggu.' akun menunggu pemeriksaan', route('app.verifikasi-akun'), 'identification'] : null,
        $user->can('verifikasi-desa') ? ['Verifikasi usulan desa', 'Pilih sesuai kuota, surat pengantar, ajukan', route('app.verifikasi-desa'), 'clipboard-document-check'] : null,
        $user->hasAnyRole(['kasi_kecamatan', 'camat', 'mui_kecamatan']) ? ['Verifikasi kecamatan', 'Verifikasi, rekomendasi, rekap dan Berita Acara', route('app.verifikasi-kecamatan'), 'building-office-2'] : null,
        $user->hasAnyRole(['admin_kesra', 'mui_kabupaten']) ? ['Validasi kabupaten', 'Validasi, persetujuan MUI, daftar nominatif', route('app.verifikasi-kabupaten'), 'shield-check'] : null,
        $user->can('lihat-laporan') ? ['Laporan', 'Rekap usulan dan ekspor', route('app.laporan'), 'chart-bar'] : null,
        $user->can('lihat-dasbor-pimpinan') ? ['Dasbor pimpinan', 'Ringkasan seluruh kabupaten', route('app.dasbor'), 'presentation-chart-line'] : null,
        $user->hasRole('admin_kesra') ? ['Panel administrasi', 'Konten, master data, akun, pengaturan', url('/admin'), 'cog-6-tooth'] : null,
    ]);
@endphp

@section('content')
<x-status-sesi />

@if (session('kode_pemulihan'))
    <section aria-labelledby="judul-pemulihan" class="mb-8 rounded-2xl border-2 border-aksen-500 bg-aksen-100 p-6">
        <h2 id="judul-pemulihan" class="font-display text-xl font-bold text-brand-900">Simpan kode pemulihan Anda</h2>
        <p class="mt-1 text-ink">Kode ini dipakai bila Anda kehilangan akses ke aplikasi autentikator. <strong>Hanya tampil sekali.</strong> Setiap kode hanya berlaku satu kali.</p>
        <ul class="mt-4 grid gap-2 font-mono text-lg sm:grid-cols-2">
            @foreach (session('kode_pemulihan') as $kode)<li class="rounded-lg bg-white px-3 py-2">{{ $kode }}</li>@endforeach
        </ul>
    </section>
@endif

{{-- Sambutan --}}
<section aria-labelledby="judul-sambutan" class="relative overflow-hidden rounded-[var(--radius-card)] bg-gradient-to-br from-brand-800 via-brand-700 to-brand-600 p-6 text-white shadow-lg sm:p-8">
    <div class="pointer-events-none absolute -top-16 -right-10 size-56 rounded-full bg-white/10" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-20 right-40 size-40 rounded-full bg-aksen-400/20" aria-hidden="true"></div>
    <div class="relative flex flex-wrap items-end justify-between gap-6">
        <div class="min-w-0">
            <p class="text-sm font-medium text-brand-100">{{ $salam }},</p>
            <h1 id="judul-sambutan" class="mt-1 font-display text-2xl font-bold text-white sm:text-3xl">Selamat datang, {{ $user->name }}</h1>
            <p class="mt-2 flex flex-wrap items-center gap-2 text-brand-50">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-sm font-semibold"><x-heroicon-m-user-circle class="size-4" aria-hidden="true" />Masuk sebagai {{ $label }}</span>
                @if ($tahun)<span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-sm font-semibold"><x-heroicon-m-calendar class="size-4" aria-hidden="true" />Tahun anggaran {{ $tahun->tahun }}</span>@endif
            </p>
        </div>
        <p class="text-sm text-brand-100"><time datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('l, j F Y') }}</time></p>
    </div>
</section>

@if ($peran === 'pemohon')
    <div class="mt-6 space-y-6">
        @if ($user->status === StatusAkun::MenungguVerifikasi)
            <div role="status" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4">
                <x-heroicon-s-clock class="mt-0.5 size-6 shrink-0 text-amber-800" aria-hidden="true" />
                <div><p class="font-semibold text-amber-950">Akun menunggu verifikasi desa/kelurahan</p><p class="text-sm text-amber-950">Operator desa/kelurahan Anda akan memeriksa data dan foto KTP-el. Anda dapat menyiapkan draf usulan, tetapi belum dapat mengirimnya. Salah mengisi NIK atau Nomor KK? Ubah sebelum akun diverifikasi.</p><a href="{{ route('app.akun.perbaiki') }}" class="btn-outline mt-3">Ubah data akun</a></div>
            </div>
        @elseif ($user->status === StatusAkun::PerluPerbaikan)
            <div role="alert" class="flex items-start gap-3 rounded-xl border-2 border-red-700 bg-red-50 p-4">
                <x-heroicon-s-exclamation-triangle class="mt-0.5 size-6 shrink-0 text-red-800" aria-hidden="true" />
                <div><p class="font-semibold text-red-900">Akun perlu diperbaiki</p><p class="text-sm text-red-900">Periksa catatan operator desa/kelurahan, lalu perbarui data Anda.</p><a href="{{ route('app.akun.perbaiki') }}" class="btn-primary mt-3">Perbaiki akun</a></div>
            </div>
        @elseif ($user->status === StatusAkun::Terverifikasi)
            <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <x-heroicon-s-check-badge class="mt-0.5 size-6 shrink-0 text-emerald-800" aria-hidden="true" />
                <p class="font-semibold text-emerald-950">Akun terverifikasi. Anda dapat mengajukan usulan saat pendaftaran dibuka.</p>
            </div>
        @endif

        @if ($usulan)
            <x-app.panel judul="Perkembangan usulan Anda" ikon="map">
                <x-slot:aksi><x-app.lencana :status="$usulan->status" /></x-slot:aksi>
                @if ($posisi === false)
                    <p class="text-muted">{{ $usulan->status === StatusUsulan::Draf ? 'Usulan masih berupa draf. Lengkapi data dan berkas, lalu kirim.' : 'Status saat ini: '.$usulan->status->label().'.' }}</p>
                @else
                    <ol class="grid gap-3 sm:grid-cols-4 lg:grid-cols-8" aria-label="Tahapan usulan">
                        @foreach ($tahap as $i => [$s, $teks])
                            @php($keadaan = $i < $posisi ? 'selesai' : ($i === $posisi ? 'aktif' : 'nanti'))
                            <li class="flex items-center gap-2 lg:flex-col lg:text-center" @if ($keadaan === 'aktif') aria-current="step" @endif>
                                <span @class([
                                    'inline-flex size-9 shrink-0 items-center justify-center rounded-full text-sm font-bold',
                                    'bg-brand-700 text-white' => $keadaan === 'selesai',
                                    'bg-white text-brand-800 ring-4 ring-brand-300' => $keadaan === 'aktif',
                                    'bg-gray-100 text-gray-700' => $keadaan === 'nanti',
                                ])>@if ($keadaan === 'selesai')<x-heroicon-m-check class="size-5" aria-hidden="true" />@else{{ $i + 1 }}@endif</span>
                                <span class="text-sm {{ $keadaan === 'nanti' ? 'text-muted' : 'font-semibold text-brand-900' }}">{{ $teks }}<span class="sr-only"> ({{ ['selesai' => 'selesai', 'aktif' => 'tahap saat ini', 'nanti' => 'belum'][$keadaan] }})</span></span>
                            </li>
                        @endforeach
                    </ol>
                @endif
                <a href="{{ route('app.usulan') }}" class="btn-primary mt-5">Buka usulan saya <x-heroicon-m-arrow-right class="size-5" aria-hidden="true" /></a>
            </x-app.panel>
        @endif
    </div>
@elseif ($ringkasan)
    <section aria-labelledby="judul-ringkasan" class="mt-6">
        <h2 id="judul-ringkasan" class="sr-only">Ringkasan usulan di wilayah Anda</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-app.stat label="Total usulan" :nilai="number_format($ringkasan['total'], 0, ',', '.')" ikon="document-duplicate" nada="merek" keterangan="Di wilayah Anda" />
            <x-app.stat label="Dalam proses" :nilai="number_format($ringkasan['proses'] + $ringkasan['netral'], 0, ',', '.')" ikon="arrow-path" nada="proses" keterangan="Menunggu tindak lanjut" />
            <x-app.stat label="Disetujui" :nilai="number_format($ringkasan['sukses'], 0, ',', '.')" ikon="check-circle" nada="sukses" keterangan="MUI, nominatif, SK" />
            <x-app.stat label="Revisi / ditolak" :nilai="number_format($ringkasan['peringatan'] + $ringkasan['bahaya'], 0, ',', '.')" ikon="exclamation-triangle" nada="peringatan" keterangan="Perlu perhatian" />
        </div>
    </section>
@endif

<div class="mt-8 grid gap-6 lg:grid-cols-3">
    <section aria-labelledby="judul-pintasan" class="lg:col-span-2">
        <h2 id="judul-pintasan" class="mb-4 font-display text-lg font-semibold text-brand-900">Menu kerja</h2>
        @if ($pintasan)
            <ul class="grid gap-4 sm:grid-cols-2">
                @foreach ($pintasan as [$judul, $ket, $url, $ikon])
                    <li>
                        <a href="{{ $url }}" class="kartu-interaktif group flex h-full items-center gap-4 p-5">
                            <span class="ikon-bulat transition-colors group-hover:bg-brand-700 group-hover:text-white">@svg('heroicon-o-'.$ikon, 'size-6', ['aria-hidden' => 'true'])</span>
                            <span class="min-w-0"><span class="block font-display font-semibold text-brand-900">{{ $judul }}</span><span class="text-sm text-muted">{{ $ket }}</span></span>
                            <x-heroicon-m-chevron-right class="ml-auto size-5 shrink-0 text-brand-300 transition-transform group-hover:translate-x-0.5 group-hover:text-brand-600" aria-hidden="true" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <x-app.kosong ikon="squares-2x2" judul="Belum ada menu kerja">Menu kerja untuk peran ini akan tersedia pada rilis berikutnya.</x-app.kosong>
        @endif
    </section>

    <x-app.panel judul="Pemberitahuan terbaru" ikon="bell" id="judul-terbaru" class="h-fit">
        @if ($terbaru->isEmpty())
            <p class="text-muted">Belum ada pemberitahuan.</p>
        @else
            <ul class="space-y-4">
                @foreach ($terbaru as $n)
                    <li class="flex gap-3">
                        <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ $n->read_at ? 'bg-brand-200' : 'bg-brand-600' }}" aria-hidden="true"></span>
                        <span class="min-w-0">
                            <span class="block font-semibold text-ink">{{ $n->data['judul'] ?? 'Pemberitahuan' }}@unless ($n->read_at)<span class="sr-only"> (belum dibaca)</span>@endunless</span>
                            <span class="block text-sm text-muted">{{ $n->created_at?->diffForHumans() }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('app.notifikasi') }}" class="mt-4 inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-brand-700 hover:underline">Lihat semua pemberitahuan <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" /></a>
    </x-app.panel>
</div>
@endsection
