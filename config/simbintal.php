<?php

return [
    // Tombol Daftar/Masuk di website publik mengarah ke aplikasi hanya bila true.
    'pendaftaran_aktif' => (bool) env('SIMBINTAL_PENDAFTARAN_AKTIF', false),

    'instansi' => [
        'nama' => 'Bagian Kesejahteraan Rakyat',
        'induk' => 'Sekretariat Daerah Kabupaten Tangerang',
    ],
];
