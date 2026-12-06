{{-- Logo daerah "Kabupaten Tangerang Gemilang" (rasio 360:182). Tampilkan di atas latar putih; tinggi diatur lewat $kelas. --}}
<img src="{{ asset('images/logo-tangerang-gemilang.png') }}" width="360" height="182"
     alt="{{ $alt ?? 'Kabupaten Tangerang Gemilang' }}"
     class="{{ $kelas ?? 'h-10' }} w-auto shrink-0 object-contain" decoding="async">
