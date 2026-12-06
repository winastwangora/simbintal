@props(['ikon' => 'inbox', 'judul' => 'Belum ada data'])
<div role="status" {{ $attributes->class(['kosong']) }}>
    <span class="ikon-kosong" aria-hidden="true">@svg('heroicon-o-'.$ikon, 'size-8')</span>
    <p class="font-display text-lg font-semibold text-brand-900">{{ $judul }}</p>
    @if ($slot->isNotEmpty())<p class="mt-1 max-w-md text-muted">{{ $slot }}</p>@endif
</div>
