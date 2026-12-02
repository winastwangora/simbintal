<?php

return [
    // Tombol Daftar/Masuk di website publik mengarah ke aplikasi hanya bila true.
    'pendaftaran_aktif' => (bool) env('SIMBINTAL_PENDAFTARAN_AKTIF', false),

    'cms' => [
        // US-4.6: satu_tingkat atau dua_tingkat (tinjauan oleh orang lain sebelum terbit).
        'alur_terbit' => env('CMS_ALUR_TERBIT', 'dua_tingkat'),
    ],

    'cache_halaman' => [
        'aktif' => (bool) env('CACHE_HALAMAN', true),
        'ttl' => (int) env('CACHE_HALAMAN_TTL', 600),
    ],

    'media' => [
        'disk' => env('MEDIA_DISK', 'public'),
        // Lebar varian WebP yang dibuat (px); tidak pernah memperbesar gambar.
        'lebar' => [480, 768, 1200, 1600],
        'kualitas' => 82,
        'maks_ukuran_kb' => 5120,
        // Batas piksel (lebar x tinggi) untuk mencegah gambar bom dekompresi.
        'maks_piksel' => 25_000_000,
        'mime_diizinkan' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    'instansi' => [
        'nama' => 'Bagian Kesejahteraan Rakyat',
        'induk' => 'Sekretariat Daerah Kabupaten Tangerang',
    ],
];
