<?php

return [
    // Tombol Daftar/Masuk di website publik mengarah ke aplikasi hanya bila true.
    'pendaftaran_aktif' => (bool) env('SIMBINTAL_PENDAFTARAN_AKTIF', false),

    'cms' => [
        // US-4.6: satu_tingkat atau dua_tingkat (tinjauan oleh orang lain sebelum terbit).
        'alur_terbit' => env('CMS_ALUR_TERBIT', 'dua_tingkat'),
    ],

    'instansi' => [
        'nama' => 'Bagian Kesejahteraan Rakyat',
        'induk' => 'Sekretariat Daerah Kabupaten Tangerang',
    ],
];
