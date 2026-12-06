@extends('app.layouts.app')

@section('title', 'SK | SIMBINTAL')

@section('content')
<x-status-sesi />
<nav aria-label="Remah roti" class="mb-2 text-sm"><a href="{{ route('app.verifikasi-kabupaten.nominatif', $program->value) }}" class="inline-flex min-h-11 items-center text-muted hover:text-brand-800 hover:underline">Daftar nominatif</a></nav>
<h1 class="judul-bagian">{{ $jenis->label() }}: {{ $program->label() }}</h1>
<p class="mt-1 text-muted">Tahun anggaran {{ $tahun->tahun }}.</p>

<div class="mt-6 space-y-6">
    <section class="kartu p-5 sm:p-6" aria-labelledby="j-buat">
        <h2 id="j-buat" class="font-display text-lg font-bold text-brand-900">Buat draf SK</h2>
        @if ($daftar?->terkunci)
            <form method="post" action="{{ route('app.sk.buat', $program->value) }}" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                <label class="block"><span class="font-semibold">Nomor SK</span><input name="nomor_sk" maxlength="100" required class="mt-1 block w-full max-w-full rounded-lg sm:w-72 border-2 border-gray-500 p-2"></label>
                <button class="btn-primary">Buat draf versi baru</button>
            </form>
        @else
            <p class="mt-2 text-muted">Daftar nominatif belum dikunci.</p>
        @endif
    </section>

    <section class="kartu p-5 sm:p-6" aria-labelledby="j-draf">
        <h2 id="j-draf" class="font-display text-lg font-bold text-brand-900">Riwayat draf</h2>
        @forelse ($draf as $d)
            @php($m = $d['model'])
            <div class="mt-3 border-t pt-3">
                <p class="font-semibold">Versi {{ $m->versi }} · {{ $m->nomor_sk }} · {{ $m->status }}@if ($m->usang) · <span class="text-red-800">usang</span>@endif</p>
                @if ($m->pesan_galat)<p class="text-red-800" role="alert">{{ $m->pesan_galat }}</p>@endif
                <p class="mt-1 flex flex-wrap gap-4 text-sm">
                    @if ($m->path_docx)<a class="underline" href="{{ $d['url']['docx'] }}">DOCX</a>@endif
                    @if ($m->path_xlsx)<a class="underline" href="{{ $d['url']['xlsx'] }}">XLSX</a>@endif
                    @if ($m->path_pdf)<a class="underline" href="{{ $d['url']['pdf'] }}">PDF</a>@endif
                    @if ($m->path_sk_ttd)<a class="underline" href="{{ $d['url']['ttd'] }}">SK bertanda tangan</a>@endif
                </p>
                @if ($m->status === 'selesai' && ! $m->usang && ! $m->path_sk_ttd)
                    <form method="post" action="{{ route('app.sk.unggah-sk', $m->id) }}" enctype="multipart/form-data" class="mt-2 flex flex-wrap items-end gap-3">
                        @csrf
                        <label class="block min-w-0 max-w-full"><span class="text-sm font-semibold">Unggah SK bertanda tangan (PDF)</span><input type="file" name="sk" accept="application/pdf" required class="mt-1 block max-w-full text-sm"></label>
                        <button class="btn-outline" onclick="return confirm('Tetapkan SK? Seluruh usulan pada daftar berstatus SK ditetapkan.')">Unggah dan tetapkan</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="mt-2 text-muted">Belum ada draf.</p>
        @endforelse
    </section>

    <section class="kartu p-5 sm:p-6" aria-labelledby="j-templat">
        <h2 id="j-templat" class="font-display text-lg font-bold text-brand-900">Templat</h2>
        <p class="mt-1 text-sm text-muted">Placeholder: ${nomor_sk}, ${tahun}, ${program}, ${tanggal}, ${jumlah}, ${total}; baris tabel: ${no}, ${nama}, ${nik}, ${alamat}, ${rekening}, ${nominal}, ${desa}. Tanpa templat dipakai tata letak bawaan.</p>
        <ul class="mt-2 text-sm">@foreach ($templat as $t)<li>{{ strtoupper($t->format) }} v{{ $t->versi }}@if ($t->aktif) (aktif)@endif · {{ $t->created_at?->translatedFormat('j F Y H:i') }}</li>@endforeach</ul>
        <form method="post" action="{{ route('app.sk.templat', $program->value) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-end gap-3">
            @csrf
            <label class="block"><span class="font-semibold">Format</span><select name="format" class="mt-1 block rounded-lg border-2 border-gray-500 p-2"><option value="docx">DOCX</option><option value="xlsx">XLSX</option></select></label>
            <label class="block min-w-0 max-w-full"><span class="font-semibold">Berkas</span><input type="file" name="templat" required class="mt-1 block max-w-full text-sm"></label>
            <button class="btn-outline">Unggah templat</button>
        </form>
    </section>
</div>
@endsection
