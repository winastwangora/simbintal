<?php

return [
    // Tombol Daftar/Masuk di website publik mengarah ke aplikasi hanya bila true.
    'pendaftaran_aktif' => (bool) env('SIMBINTAL_PENDAFTARAN_AKTIF', false),

    // E8/E9/E11: Gotenberg mengonversi HTML/DOCX menjadi PDF (kontainer terpisah; lihat docker-compose.yml).
    'gotenberg_url' => env('GOTENBERG_URL'),

    'cms' => [
        // US-4.6: satu_tingkat atau dua_tingkat (tinjauan oleh orang lain sebelum terbit).
        'alur_terbit' => env('CMS_ALUR_TERBIT', 'dua_tingkat'),
    ],

    // VAL-P2: kunci HMAC untuk indeks buta NIK/KK/kontak. Disimpan terpisah dari APP_KEY dan basis data;
    // buat dengan: php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'. Rotasi hanya lewat prosedur terdokumentasi.
    'blind_index_key' => env('BLIND_INDEX_KEY'),

    // Rancangan Basis Data (retensi data).
    'retensi' => [
        'notifikasi_bulan' => 12,
        'failed_jobs_jam' => 720,
    ],

    'otp' => [
        'kanal' => env('OTP_KANAL', 'surel'), // O-12: kanal awal surel; SMS/WhatsApp lewat antarmuka OtpChannel
        'panjang' => 6,
        'berlaku_menit' => 10,
        'maks_percobaan' => 5,
        'kirim_ulang_detik' => 60,
        'kirim_ulang_per_jam' => 3,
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

    // E13: cadangan terenkripsi harian. BACKUP_KEY = base64 dari 32 byte acak, disimpan terpisah dari cadangan dan APP_KEY.
    'cadangan' => [
        'kunci' => env('BACKUP_KEY'),
        'retensi_hari' => (int) env('BACKUP_RETENSI_HARI', 30),
        // Nama koneksi basis data yang dicadangkan; kosong = koneksi bawaan.
        'koneksi' => env('BACKUP_DB_CONNECTION'),
    ],

    // E13: batas ekspor langsung sebelum diantrekan (baris).
    'ekspor_ambang_antrean' => (int) env('EKSPOR_AMBANG_ANTREAN', 5000),

    'instansi' => [
        'nama' => 'Bagian Kesejahteraan Rakyat',
        'induk' => 'Sekretariat Daerah Kabupaten Tangerang',
    ],
];
