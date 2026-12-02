<?php

return [
    // Tombol Daftar/Masuk di website publik mengarah ke aplikasi hanya bila true.
    'pendaftaran_aktif' => (bool) env('SIMBINTAL_PENDAFTARAN_AKTIF', false),

    'cms' => [
        // US-4.6: satu_tingkat atau dua_tingkat (tinjauan oleh orang lain sebelum terbit).
        'alur_terbit' => env('CMS_ALUR_TERBIT', 'dua_tingkat'),
    ],

    'sandi' => [
        // SEC-01: juga periksa kebocoran kata sandi (memanggil layanan luar); aktifkan di staging/production.
        'cek_bocor' => (bool) env('SANDI_CEK_BOCOR', false),
        'panjang_min' => 10,
    ],

    'akun' => [
        // AUTH-07/12: tautan aktivasi petugas berlaku 72 jam, sekali pakai.
        'aktivasi_jam' => (int) env('AKUN_AKTIVASI_JAM', 72),
        // AUTH-09: akun tidak dipakai lebih dari N hari ditandai pada tinjauan akses.
        'tidak_dipakai_hari' => (int) env('AKUN_TIDAK_DIPAKAI_HARI', 90),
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
