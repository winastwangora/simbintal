@php($ringkas = $ringkas ?? false)
@if (config('simbintal.pendaftaran_aktif'))
    <a href="{{ url('/daftar') }}" class="btn-primary {{ $ringkas ? 'min-h-11 px-4 py-2 text-[0.95rem] whitespace-nowrap' : '' }}">
        <x-heroicon-o-user-plus class="size-5" aria-hidden="true" />
        Daftar SIMBINTAL
    </a>
    <a href="{{ url('/masuk') }}" class="btn-outline {{ $ringkas ? 'min-h-11 px-4 py-2 text-[0.95rem] whitespace-nowrap' : '' }}">
        <x-heroicon-o-arrow-right-end-on-rectangle class="size-5" aria-hidden="true" />
        Masuk
    </a>
@else
    <a href="{{ route('layanan') }}#pendaftaran" class="btn-outline {{ $ringkas ? 'min-h-11 px-4 py-2 text-[0.95rem] whitespace-nowrap' : '' }}">
        <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
        Pendaftaran segera dibuka
    </a>
@endif
