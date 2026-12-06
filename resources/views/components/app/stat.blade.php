@props(['label', 'nilai', 'ikon' => 'chart-bar', 'nada' => 'proses', 'keterangan' => null])
<div {{ $attributes->class(['stat', 'stat-'.$nada]) }}>
    <span class="stat-ikon" aria-hidden="true">@svg('heroicon-o-'.$ikon, 'size-6')</span>
    <div class="min-w-0">
        <p class="text-sm font-medium text-muted">{{ $label }}</p>
        <p class="font-display text-3xl leading-tight font-bold text-brand-900 tabular-nums">{{ $nilai }}</p>
        @if ($keterangan)<p class="text-xs text-muted">{{ $keterangan }}</p>@endif
    </div>
</div>
