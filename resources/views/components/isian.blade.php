@props(['name', 'label', 'type' => 'text', 'petunjuk' => null, 'wajib' => true, 'nilai' => null])

@php
    $id = 'isian-'.str_replace(['.', '[', ']'], '-', $name);
    $galat = $errors->first($name);
    $deskripsi = trim(($petunjuk ? "{$id}-petunjuk " : '').($galat ? "{$id}-galat" : ''));
    $sensitif = in_array($type, ['password'], true);
@endphp
<div>
    <label for="{{ $id }}" class="label-isian">{{ $label }}@unless ($wajib)<span class="font-normal text-muted"> (opsional)</span>@endunless</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if (! $sensitif) value="{{ old($name, $nilai) }}" @endif
           @if ($wajib) required aria-required="true" @endif
           @if ($galat) aria-invalid="true" @endif
           @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
           {{ $attributes->merge(['class' => 'input']) }}>
    @if ($petunjuk)<p id="{{ $id }}-petunjuk" class="petunjuk-isian">{{ $petunjuk }}</p>@endif
    @if ($galat)
        <p id="{{ $id }}-galat" class="galat-isian"><x-heroicon-s-exclamation-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" /><span><span class="sr-only">Galat: </span>{{ $galat }}</span></p>
    @endif
</div>
