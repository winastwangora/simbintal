<?php

return [

    /*
    | Alamat proxy/penyeimbang beban yang meneruskan permintaan ke nginx aplikasi (TLS diakhiri di sana).
    | Isi daftar IP/CIDR dipisah koma, atau '*' untuk mempercayai alamat pemanggil langsung. Tanpa nilai ini
    | X-Forwarded-Proto diabaikan: HSTS tidak terkirim dan URL yang dibangkitkan memakai http://.
    */
    'proxies' => env('TRUSTED_PROXIES'),

];
