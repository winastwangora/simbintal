{{-- Lambang Pemerintah Kabupaten Tangerang. Rasio asli 163:192; tinggi diatur lewat $kelas. --}}
<picture>
    <source srcset="{{ asset('images/logo-kab-tangerang.webp') }}" type="image/webp">
    <img src="{{ asset('images/logo-kab-tangerang.png') }}" width="163" height="192"
         alt="{{ $alt ?? 'Lambang Kabupaten Tangerang' }}"
         class="{{ $kelas ?? 'h-11' }} w-auto shrink-0 object-contain" decoding="async">
</picture>
