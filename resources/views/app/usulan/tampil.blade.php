@extends('app.layouts.app')

@section('title', 'Usulan saya | SIMBINTAL')

@php
    use App\Modules\Usulan\Enums\JenisBerkas;
    use App\Modules\Usulan\Enums\JenisPernyataan;
    use App\Modules\Wilayah\Enums\ProgramInsentif;

    $data = $usulan->data_program ?? [];
    $boleh = $usulan->status->bisaDiubahPemohon();
    $user = auth()->user();
    $galatBerkas = $errors->getBag('berkas');
@endphp

@section('content')
<x-status-sesi />
<a href="{{ route('app.beranda') }}" class="text-sm font-semibold text-brand-700 underline underline-offset-2">&larr; Beranda</a>
<h1 class="judul-bagian mt-3">Usulan {{ $usulan->program->label() }}</h1>
<p class="mt-1 text-muted">Tahun anggaran {{ $usulan->tahunAnggaran->tahun }} &middot; {{ $usulan->desaKelurahan->nama }}</p>

<p class="mt-4 inline-flex items-center gap-2 rounded-full border-2 border-brand-600 bg-brand-50 px-4 py-1.5 font-semibold text-brand-900" role="status">
    <x-heroicon-s-flag class="size-5" aria-hidden="true" /> {{ $usulan->status->label() }}
</p>

@if (! $jadwalBuka && $boleh)
    <div role="status" class="mt-4 rounded-xl border-2 border-aksen-500 bg-aksen-100 p-4 text-ink">
        @if ($jadwal)
            Pendaftaran {{ $usulan->program->label() }} dibuka {{ $jadwal->mulai->translatedFormat('j F Y H:i') }} sampai {{ $jadwal->selesai->translatedFormat('j F Y H:i') }}. Anda tetap dapat menyiapkan draf.
        @else
            Jadwal pendaftaran belum ditetapkan. Anda tetap dapat menyiapkan draf.
        @endif
    </div>
@endif

<x-ringkasan-galat />

<div class="mt-8 grid gap-8 lg:grid-cols-[1fr_20rem]">
<div class="space-y-8">
    {{-- Isian (US-6.1, US-6.3) --}}
    <section aria-labelledby="judul-isian" class="kartu p-5 sm:p-6">
        <h2 id="judul-isian" class="font-display text-lg font-bold text-brand-900">Data usulan</h2>
        <form method="post" action="{{ route('app.usulan.draf') }}" data-draf-form data-kunci="usulan-draf-{{ $usulan->ulid }}" data-boleh="{{ $boleh ? '1' : '0' }}" class="mt-4 space-y-5" novalidate>
            @csrf
            <fieldset @disabled(! $boleh) class="space-y-5">
                @if ($usulan->program === ProgramInsentif::GuruNgaji)
                    <x-isian name="data_program[lama_mengajar_tahun]" label="Lama mengajar (tahun)" type="number" inputmode="numeric" min="0" max="80" :nilai="$data['lama_mengajar_tahun'] ?? null" :wajib="false" />
                    <x-isian name="data_program[jumlah_murid]" label="Jumlah murid" type="number" inputmode="numeric" min="1" max="500" :nilai="$data['jumlah_murid'] ?? null" :wajib="false" />
                    <x-isian name="data_program[tempat_mengajar]" label="Tempat mengajar" maxlength="150" :nilai="$data['tempat_mengajar'] ?? null" :wajib="false" />
                @else
                    <div>
                        <label for="isian-data_program-pengalaman" class="label-isian">Pengalaman</label>
                        <textarea id="isian-data_program-pengalaman" name="data_program[pengalaman]" rows="4" maxlength="1000" class="input">{{ $data['pengalaman'] ?? '' }}</textarea>
                    </div>
                    <x-isian name="data_program[wilayah_layanan]" label="Wilayah layanan" maxlength="200" :nilai="$data['wilayah_layanan'] ?? null" :wajib="false" />
                @endif
                <x-isian name="rekening_bjb" label="Nomor rekening Bank BJB" inputmode="numeric" maxlength="20" :nilai="$pemohon->rekening_bjb" :wajib="false" petunjuk="8 sampai 20 digit angka." />
                <x-isian name="npwp" label="NPWP" inputmode="numeric" maxlength="16" :nilai="$pemohon->npwp" :wajib="false" petunjuk="15 atau 16 digit angka, tanpa titik dan strip." />
            </fieldset>
            <p class="text-sm text-muted" role="status" aria-live="polite" data-draf-status>@if ($boleh) Perubahan tersimpan otomatis. @else Usulan sudah dikirim dan tidak dapat diubah. @endif</p>
            @if ($boleh)<noscript><button class="btn-primary">Simpan draf</button></noscript>@endif
        </form>
    </section>

    {{-- Berkas (US-6.2) --}}
    <section aria-labelledby="judul-berkas" class="kartu p-5 sm:p-6">
        <h2 id="judul-berkas" class="font-display text-lg font-bold text-brand-900">Berkas wajib</h2>
        <p class="mt-1 text-sm text-muted">Foto atau PDF. Foto otomatis diperkecil; maksimal 2 MB per berkas.</p>
        <ul class="mt-4 space-y-5">
            @foreach (JenisBerkas::cases() as $jenis)
                @php $ada = $berkas[$jenis->value] ?? null; @endphp
                <li id="berkas-{{ $jenis->value }}" class="border-t border-brand-100 pt-4 first:border-0 first:pt-0">
                    <p class="font-semibold text-brand-900">{{ $jenis->label() }}
                        @if ($ada)<span class="ml-2 rounded-full bg-brand-50 px-2 py-0.5 text-sm font-medium text-brand-800">Terunggah ({{ number_format($ada->ukuran / 1024, 0) }} KB)</span>
                        @else<span class="ml-2 rounded-full bg-aksen-100 px-2 py-0.5 text-sm font-medium text-ink">Belum ada</span>@endif
                    </p>
                    @if ($ada)<a href="{{ $urlBerkas[$jenis->value] }}" target="_blank" rel="noopener" class="text-sm font-semibold text-brand-700 underline underline-offset-2">Lihat berkas</a>@endif
                    @if ($galatBerkas->has($jenis->value))<p role="alert" class="mt-1 text-sm font-medium text-red-800">{{ $galatBerkas->first($jenis->value) }}</p>@endif
                    @if ($boleh)
                        <form method="post" action="{{ route('app.usulan.berkas', $jenis->value) }}" enctype="multipart/form-data" data-kompres class="mt-2 flex flex-wrap items-center gap-3">
                            @csrf
                            <label for="berkas-input-{{ $jenis->value }}" class="sr-only">Pilih berkas {{ $jenis->label() }}</label>
                            <input id="berkas-input-{{ $jenis->value }}" type="file" name="berkas" required accept="image/*,application/pdf" capture="environment" class="min-h-11 max-w-full text-sm">
                            <button class="btn-outline min-h-11 px-4 py-2 text-[0.95rem]">{{ $ada ? 'Ganti' : 'Unggah' }}</button>
                            <span data-ktp-status class="text-sm text-muted" aria-live="polite"></span>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Pernyataan (US-6.4) --}}
    <section id="pernyataan" aria-labelledby="judul-pernyataan" class="kartu p-5 sm:p-6">
        <h2 id="judul-pernyataan" class="font-display text-lg font-bold text-brand-900">Pernyataan</h2>
        <form method="post" action="{{ route('app.usulan.pernyataan') }}" class="mt-4 space-y-4">
            @csrf
            @foreach (JenisPernyataan::cases() as $p)
                @php $sudah = in_array($p->value, $setuju, true); @endphp
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="pernyataan[{{ $p->value }}]" value="1" class="mt-1 size-5 rounded border-2 border-gray-500 accent-brand-700" @checked($sudah) @disabled($sudah || ! $boleh)>
                    <span><span class="block font-semibold text-brand-900">{{ $p->judul() }}</span><span class="text-[0.95rem] text-ink">{{ $p->teks() }}</span></span>
                </label>
            @endforeach
            @if ($boleh)<button class="btn-outline">Simpan persetujuan</button>@endif
        </form>
    </section>

    {{-- Hasil validasi (US-7.1) --}}
    @if ($validasi->isNotEmpty())
        <section aria-labelledby="judul-validasi" class="kartu p-5 sm:p-6">
            <h2 id="judul-validasi" class="font-display text-lg font-bold text-brand-900">Pemeriksaan data</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($validasi as $h)
                    <li class="flex items-start gap-2 text-sm">
                        <span class="shrink-0 rounded-full border-2 px-2 py-0.5 font-semibold {{ $h->hasil->value === 'diblokir' ? 'border-red-700 text-red-800' : ($h->hasil->value === 'lolos' ? 'border-brand-600 text-brand-900' : 'border-aksen-500 text-ink') }}">{{ $h->hasil->label() }}</span>
                        <span>{{ $h->pesan }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($usulan->status === \App\Modules\Usulan\Enums\StatusUsulan::PerluRevisi)
        <section aria-labelledby="judul-ulang" class="kartu p-5 sm:p-6">
            <h2 id="judul-ulang" class="font-display text-lg font-bold text-brand-900">Ajukan ulang setelah revisi</h2>
            <p class="mt-2 text-muted">Perbaiki isian atau berkas sesuai catatan di atas, lalu ajukan ulang.</p>
            <form method="post" action="{{ route('app.usulan.ajukan-ulang') }}" class="mt-4">@csrf<button class="btn-primary">Ajukan ulang</button></form>
        </section>
    @endif

    @if ($boleh && $usulan->status === \App\Modules\Usulan\Enums\StatusUsulan::Draf)
        <section aria-labelledby="judul-kirim" class="kartu p-5 sm:p-6">
            <h2 id="judul-kirim" class="font-display text-lg font-bold text-brand-900">Kirim usulan</h2>
            @if (! $bisaKirim)
                <p class="mt-2 text-muted">
                    @if ($user->status !== \App\Modules\Akun\Enums\StatusAkun::Terverifikasi) Tombol kirim aktif setelah akun Anda diverifikasi operator desa/kelurahan.
                    @else Tombol kirim aktif saat pendaftaran dibuka. @endif
                </p>
            @endif
            <form method="post" action="{{ route('app.usulan.kirim') }}" class="mt-4">
                @csrf
                <button class="btn-primary" @disabled(! $bisaKirim) onclick="return confirm('Kirim usulan sekarang? Setelah dikirim, data tidak dapat diubah.')">Kirim usulan</button>
            </form>
        </section>
    @endif
</div>

{{-- Linimasa (US-6.6) --}}
<aside aria-labelledby="judul-linimasa" class="kartu h-fit p-5">
    <h2 id="judul-linimasa" class="font-display text-lg font-bold text-brand-900">Riwayat status</h2>
    <ol class="mt-4 space-y-4 border-l-2 border-brand-100 pl-4">
        @foreach ($usulan->riwayat->sortByDesc('id') as $r)
            <li>
                <p class="font-semibold text-brand-900">{{ $r->ke->label() }}</p>
                <p class="text-sm text-muted"><time datetime="{{ $r->created_at->toIso8601String() }}">{{ $r->created_at->translatedFormat('j F Y H:i') }}</time></p>
                @if ($r->catatan)<p class="mt-1 text-sm text-ink">Catatan: {{ $r->catatan }}</p>@endif
            </li>
        @endforeach
    </ol>
</aside>
</div>
@endsection
