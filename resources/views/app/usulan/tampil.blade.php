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
<x-app.kepala ikon="document-text" :jejak="[['Usulan saya', null]]">
    <x-slot:judul>Usulan {{ $usulan->program->label() }}</x-slot:judul>
    <x-slot:sub>Tahun anggaran {{ $usulan->tahunAnggaran->tahun }} &middot; {{ $usulan->desaKelurahan->nama }}@if ($usulan->nomor) &middot; Nomor usulan <strong class="font-semibold">{{ $usulan->nomor }}</strong>@endif</x-slot:sub>
    <x-slot:info><p class="mt-3" role="status"><span class="sr-only">Status usulan: </span><x-app.lencana :status="$usulan->status" class="text-sm" /></p></x-slot:info>
</x-app.kepala>

@if (! $jadwalBuka && $boleh)
    <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-[#c3cdf0] bg-[#eef1fb] p-4 text-aksen-600"><x-heroicon-s-information-circle class="mt-0.5 size-5 shrink-0" aria-hidden="true" /><div>
        @if ($jadwal)
            Pendaftaran {{ $usulan->program->label() }} dibuka {{ $jadwal->mulai->translatedFormat('j F Y H:i') }} sampai {{ $jadwal->selesai->translatedFormat('j F Y H:i') }}. Anda tetap dapat menyiapkan draf.
        @else
            Jadwal pendaftaran belum ditetapkan. Anda tetap dapat menyiapkan draf.
        @endif
    </div></div>
@endif

<x-ringkasan-galat />

<div class="grid gap-8 lg:grid-cols-[1fr_20rem]">
<div class="space-y-8">
    {{-- Isian (US-6.1, US-6.3) --}}
    <section class="panel" aria-labelledby="judul-isian">
        <div class="panel-kepala"><h2 id="judul-isian" class="font-display text-lg font-semibold text-brand-900">Data usulan</h2></div>
        <div class="panel-isi">
        <form method="post" action="{{ route('app.usulan.draf') }}" data-draf-form data-kunci="usulan-draf-{{ $usulan->ulid }}" data-boleh="{{ $boleh ? '1' : '0' }}" class="mt-4 space-y-5" novalidate>
            @csrf
            <fieldset @disabled(! $boleh) class="space-y-5">
                @if ($usulan->program === ProgramInsentif::GuruNgaji)
                    <x-isian name="data_program[lama_mengajar_tahun]" :pesan-galat="$peringatan['data_program.lama_mengajar_tahun'] ?? null" label="Lama mengajar (tahun)" type="number" inputmode="numeric" min="0" max="80" :nilai="$data['lama_mengajar_tahun'] ?? null" :wajib="false" />
                    <x-isian name="data_program[jumlah_murid]" :pesan-galat="$peringatan['data_program.jumlah_murid'] ?? null" label="Jumlah murid" type="number" inputmode="numeric" min="1" max="500" :nilai="$data['jumlah_murid'] ?? null" :wajib="false" />
                    <x-isian name="data_program[tempat_mengajar]" :pesan-galat="$peringatan['data_program.tempat_mengajar'] ?? null" label="Tempat mengajar" maxlength="150" :nilai="$data['tempat_mengajar'] ?? null" :wajib="false" />
                @else
                    <div>
                        <label for="isian-data_program-pengalaman" class="label-isian">Pengalaman</label>
                        <textarea id="isian-data_program-pengalaman" name="data_program[pengalaman]" rows="4" maxlength="1000" class="input">{{ $data['pengalaman'] ?? '' }}</textarea>
                    </div>
                    <x-isian name="data_program[wilayah_layanan]" :pesan-galat="$peringatan['data_program.wilayah_layanan'] ?? null" label="Wilayah layanan" maxlength="200" :nilai="$data['wilayah_layanan'] ?? null" :wajib="false" />
                @endif
                <x-isian name="kk" :pesan-galat="$peringatan['kk'] ?? null" label="Nomor Kartu Keluarga (KK)" inputmode="numeric" autocomplete="off" maxlength="22" :nilai="$pemohon->kk" petunjuk="16 digit sesuai Kartu Keluarga. Wajib diisi sebelum usulan dikirim." />
                <x-isian name="rekening_bjb" :pesan-galat="$peringatan['rekening_bjb'] ?? null" label="Nomor rekening Bank BJB" inputmode="numeric" maxlength="20" :nilai="$pemohon->rekening_bjb" :wajib="false" petunjuk="8 sampai 20 digit angka." />
                <x-isian name="npwp" :pesan-galat="$peringatan['npwp'] ?? null" label="NPWP" inputmode="numeric" maxlength="16" :nilai="$pemohon->npwp" :wajib="false" petunjuk="15 atau 16 digit angka, tanpa titik dan strip." />
            </fieldset>
            <p class="text-sm text-muted" role="status" aria-live="polite" data-draf-status>@if ($boleh) Perubahan tersimpan otomatis. @else Usulan sudah dikirim dan tidak dapat diubah. @endif</p>
            @if ($boleh)<noscript><button class="btn-primary">Simpan draf</button></noscript>@endif
        </form>
        </div>
    </section>

    {{-- Berkas (US-6.2) --}}
    <section class="panel" aria-labelledby="judul-berkas">
        <div class="panel-kepala"><h2 id="judul-berkas" class="font-display text-lg font-semibold text-brand-900">Berkas wajib</h2></div>
        <div class="panel-isi">
        <p class="mt-1 text-sm text-muted">Foto atau PDF. Foto otomatis diperkecil; maksimal 2 MB per berkas.</p>
        <ul class="mt-4 space-y-5">
            @foreach (JenisBerkas::cases() as $jenis)
                @php $ada = $berkas[$jenis->value] ?? null; @endphp
                <li id="berkas-{{ $jenis->value }}" class="border-t border-brand-100 pt-4 first:border-0 first:pt-0">
                    <p class="font-semibold text-brand-900">{{ $jenis->label() }}
                        @if ($ada)<span class="lencana lencana-sukses ml-2"><x-heroicon-m-check-circle class="size-4" aria-hidden="true" />Terunggah ({{ number_format($ada->ukuran / 1024, 0) }} KB)</span>
                        @else<span class="lencana lencana-netral ml-2"><x-heroicon-m-minus-circle class="size-4" aria-hidden="true" />Belum ada</span>@endif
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
        </div>
    </section>

    {{-- Pernyataan (US-6.4) --}}
    <section class="panel" id="pernyataan" aria-labelledby="judul-pernyataan">
        <div class="panel-kepala"><h2 id="judul-pernyataan" class="font-display text-lg font-semibold text-brand-900">Pernyataan</h2></div>
        <div class="panel-isi">
        <form method="post" action="{{ route('app.usulan.pernyataan') }}" class="mt-4 space-y-4">
            @csrf
            @foreach (JenisPernyataan::untuk($usulan->program) as $p)
                @php $sudah = in_array($p->value, $setuju, true); @endphp
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="pernyataan[{{ $p->value }}]" value="1" class="mt-1 size-5 rounded border-2 border-gray-500 accent-brand-700" @checked($sudah) @disabled($sudah || ! $boleh)>
                    <span><span class="block font-semibold text-brand-900">{{ $p->judul() }}</span><span class="text-[0.95rem] text-ink">{{ $p->teks() }}</span></span>
                </label>
            @endforeach
            @if ($boleh)<button class="btn-outline">Simpan persetujuan</button>@endif
        </form>
        </div>
    </section>

    {{-- Hasil validasi (US-7.1) --}}
    @if ($validasi->isNotEmpty())
        <section class="panel" aria-labelledby="judul-validasi">
        <div class="panel-kepala"><h2 id="judul-validasi" class="font-display text-lg font-semibold text-brand-900">Pemeriksaan data</h2></div>
        <div class="panel-isi">
            <ul class="mt-3 space-y-2">
                @foreach ($validasi as $h)
                    <li class="flex items-start gap-2 text-sm">
                        <span class="lencana shrink-0 {{ $h->hasil->value === 'diblokir' ? 'lencana-bahaya' : ($h->hasil->value === 'lolos' ? 'lencana-sukses' : 'lencana-peringatan') }}">{{ $h->hasil->label() }}</span>
                        <span>{{ $h->pesan }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
    @endif

    @if ($usulan->status === \App\Modules\Usulan\Enums\StatusUsulan::PerluRevisi)
        <section class="panel" aria-labelledby="judul-ulang">
        <div class="panel-kepala"><h2 id="judul-ulang" class="font-display text-lg font-semibold text-brand-900">Ajukan ulang setelah revisi</h2></div>
        <div class="panel-isi">
            <p class="mt-2 text-muted">Perbaiki isian atau berkas sesuai catatan di atas, lalu ajukan ulang.</p>
            <form method="post" action="{{ route('app.usulan.ajukan-ulang') }}" class="mt-4">@csrf<button class="btn-primary">Ajukan ulang</button></form>
        </div>
    </section>
    @endif

    @if ($boleh && $usulan->status === \App\Modules\Usulan\Enums\StatusUsulan::Draf)
        <section class="panel" aria-labelledby="judul-kirim">
        <div class="panel-kepala"><h2 id="judul-kirim" class="font-display text-lg font-semibold text-brand-900">Kirim usulan</h2></div>
        <div class="panel-isi">
            @if (! $bisaKirim)
                <p class="mt-2 text-muted">
                    @if ($user->status !== \App\Modules\Akun\Enums\StatusAkun::Terverifikasi) Tombol kirim aktif setelah akun Anda diverifikasi operator desa/kelurahan.
                    @else Tombol kirim aktif saat pendaftaran dibuka. @endif
                </p>
            @endif
            <form method="post" action="{{ route('app.usulan.kirim') }}" class="mt-4">
                @csrf
                <button class="btn-primary" @disabled(! $bisaKirim) data-konfirmasi="Kirim usulan sekarang? Setelah dikirim, data tidak dapat diubah.">Kirim usulan</button>
            </form>
        </div>
    </section>
    @endif
</div>

{{-- Linimasa (US-6.6) --}}
<aside aria-labelledby="judul-linimasa" class="panel h-fit lg:sticky lg:top-24">
    <div class="panel-kepala"><h2 id="judul-linimasa" class="flex items-center gap-2 font-display text-lg font-semibold text-brand-900"><x-heroicon-o-clock class="size-5 text-brand-600" aria-hidden="true" />Riwayat status</h2></div>
    <div class="panel-isi">
    <ol class="linimasa">
        @foreach ($usulan->riwayat->sortByDesc('id') as $r)
            <li>
                <p class="font-semibold text-brand-900">{{ $r->ke->label() }}</p>
                <p class="text-sm text-muted"><time datetime="{{ $r->created_at->toIso8601String() }}">{{ $r->created_at->translatedFormat('j F Y H:i') }}</time></p>
                @if ($r->catatan)<p class="mt-1 text-sm text-ink">Catatan: {{ $r->catatan }}</p>@endif
            </li>
        @endforeach
    </ol>
    @if ($sebelumnya->isNotEmpty())
        <h3 class="mt-6 border-t border-brand-100 pt-4 font-display font-semibold text-brand-900">Usulan tahun sebelumnya</h3>
        <ul class="mt-2 space-y-2">
            @foreach ($sebelumnya as $u)
                <li class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <span>{{ $u->program->label() }} {{ $u->tahunAnggaran->tahun }}</span>
                    <x-app.lencana :status="$u->status" />
                </li>
            @endforeach
        </ul>
    @endif
    </div>
</aside>
</div>
@endsection
