@extends('public.layouts.app')

@section('title', $judul.' | Bagian Kesra Kabupaten Tangerang')

@section('content')
@include('public.partials.kepala-halaman', ['judul' => $judul, 'keterangan' => $ringkas, 'jejak' => [[$judul, null]]])
<div class="container-page py-12">
    <p class="kartu p-8 text-muted">Isi halaman ini sedang disiapkan oleh Bagian Kesra.</p>
</div>
@endsection
