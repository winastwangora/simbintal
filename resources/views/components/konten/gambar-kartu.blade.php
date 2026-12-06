@props(['konten', 'sizes' => '(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw'])
{{-- Gambar unggulan kartu; tanpa gambar, tampil pola dan ikon sesuai tipe (dekoratif). --}}
<div {{ $attributes->class(['relative aspect-[16/9] overflow-hidden bg-brand-100']) }}>
    @if ($konten->gambarUtama)
        <x-gambar :media="$konten->gambarUtama" :sizes="$sizes" class="size-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-105" />
    @else
        <div class="pola-geometris flex size-full items-center justify-center bg-brand-50" aria-hidden="true">
            @svg('heroicon-o-'.$konten->tipe->ikon(), 'size-12 text-brand-300')
        </div>
    @endif
    <span class="absolute top-3 left-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-brand-800 shadow-sm">{{ $konten->tipe->label() }}</span>
</div>
