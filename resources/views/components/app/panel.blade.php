@props(['judul', 'ikon' => null, 'id' => null, 'tag' => 'section'])
@php($id ??= 'panel-'.\Illuminate\Support\Str::slug($judul))
<{{ $tag }} aria-labelledby="{{ $id }}" {{ $attributes->class(['panel']) }}>
    <div class="panel-kepala">
        <h2 id="{{ $id }}" class="flex items-center gap-2 font-display text-lg font-semibold text-brand-900">@if ($ikon)@svg('heroicon-o-'.$ikon, 'size-5 text-brand-600', ['aria-hidden' => 'true'])@endif{{ $judul }}</h2>
        {{ $aksi ?? '' }}
    </div>
    <div class="panel-isi">{{ $slot }}</div>
</{{ $tag }}>
