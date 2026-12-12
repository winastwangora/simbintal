@props(['name', 'label', 'type' => 'text', 'petunjuk' => null, 'wajib' => true, 'nilai' => null, 'pesanGalat' => null])

@php
    $id = 'isian-'.str_replace(['.', '[', ']'], '-', $name);
    $galat = $errors->first($name) ?: $pesanGalat;
    $deskripsi = trim(($petunjuk ? "{$id}-petunjuk " : '').($galat ? "{$id}-galat" : ''));
    $sensitif = in_array($type, ['password'], true);
@endphp
<div>
    <label for="{{ $id }}" class="label-isian">{{ $label }}@unless ($wajib)<span class="font-normal text-muted"> (opsional)</span>@endunless</label>
    @if ($sensitif)<div class="relative">@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if (! $sensitif) value="{{ old($name, $nilai) }}" @endif
           @if ($wajib) required aria-required="true" @endif
           @if ($galat) aria-invalid="true" @endif
           @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
           {{ $attributes->merge(['class' => $sensitif ? 'input pr-14' : 'input']) }}>
    @if ($sensitif)
        {{-- Tersembunyi tanpa JS; app.js menampilkan dan mengganti type password <-> text. --}}
        <button type="button" hidden data-tampil-sandi="{{ $id }}" aria-controls="{{ $id }}" aria-pressed="false" aria-label="Tampilkan kata sandi"
                class="absolute inset-y-[2px] right-[2px] flex w-12 items-center justify-center rounded-r-xl text-brand-700 hover:bg-brand-50 focus-visible:outline-3 focus-visible:outline-offset-[-3px] focus-visible:outline-aksen-500">
            <x-heroicon-o-eye class="size-5" aria-hidden="true" data-ikon-tampil />
            <x-heroicon-o-eye-slash class="hidden size-5" aria-hidden="true" data-ikon-sembunyi />
        </button>
    </div>
    @endif
    @if ($petunjuk)<p id="{{ $id }}-petunjuk" class="petunjuk-isian">{{ $petunjuk }}</p>@endif
    @if ($galat)
        <p id="{{ $id }}-galat" class="galat-isian"><x-heroicon-s-exclamation-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" /><span><span class="sr-only">Galat: </span>{{ $galat }}</span></p>
    @endif
</div>
