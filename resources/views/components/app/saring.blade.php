@props(['pilihan', 'label' => 'Saring menurut status'])
{{-- $pilihan: list<array{0: string, 1: string, 2: bool}> = [teks, url, aktif] --}}
<nav aria-label="{{ $label }}" {{ $attributes->class(['flex flex-wrap gap-2']) }}>
    @foreach ($pilihan as [$teks, $url, $aktif])
        <a href="{{ $url }}" @if ($aktif) aria-current="true" @endif class="chip {{ $aktif ? 'chip-aktif' : '' }}">@if ($aktif)<x-heroicon-m-check class="size-4" aria-hidden="true" />@endif{{ $teks }}</a>
    @endforeach
</nav>
