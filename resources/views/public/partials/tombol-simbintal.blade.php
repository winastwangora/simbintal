@if (config('simbintal.pendaftaran_aktif'))
    <a href="{{ url('/daftar') }}" class="btn-primary">Daftar SIMBINTAL</a>
    <a href="{{ url('/masuk') }}" class="btn-outline">Masuk</a>
@else
    <a href="{{ route('layanan') }}#pendaftaran" class="btn-outline">Pendaftaran segera dibuka</a>
@endif
