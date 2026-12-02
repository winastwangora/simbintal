@props(['media', 'sizes' => '100vw', 'eager' => false])

@php
    $besar = collect($media->varian)->sortBy('lebar')->last();
@endphp
<img
    src="{{ $media->url(768) }}"
    srcset="{{ $media->srcset() }}"
    sizes="{{ $sizes }}"
    width="{{ $besar['lebar'] }}"
    height="{{ $besar['tinggi'] }}"
    alt="{{ $media->alt }}"
    loading="{{ $eager ? 'eager' : 'lazy' }}"
    decoding="async"
    {{ $attributes }}
>
