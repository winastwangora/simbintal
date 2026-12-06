@props(['status' => null, 'label' => null, 'nada' => null, 'ikon' => null])
@php
    $label ??= $status?->label();
    $nada ??= $status?->nada() ?? 'netral';
    $ikon ??= $status?->ikon() ?? 'information-circle';
@endphp
<span {{ $attributes->class(['lencana', 'lencana-'.$nada]) }}>@svg('heroicon-m-'.$ikon, 'size-4 shrink-0', ['aria-hidden' => 'true']){{ $label }}</span>
