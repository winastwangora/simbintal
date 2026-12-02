#!/bin/sh
# Menyiapkan direktori storage dan tautan publik sebelum proses utama berjalan.
# Idempoten: aman dijalankan ulang oleh app, horizon, dan scheduler secara bersamaan.
set -e

cd /var/www/html

mkdir -p storage/app/public storage/app/private storage/framework/cache storage/framework/sessions \
         storage/framework/views storage/logs bootstrap/cache

# Pemilik harus www-data: PHP-FPM menulis ke sini (unggahan, log, cache tampilan).
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

# Tautan /storage -> storage/app/public (gambar pustaka media), setara `php artisan storage:link`.
# Dibuat sebagai root dengan ln agar tidak bergantung pada pemilik folder public di host.
if [ ! -e public/storage ] && [ ! -L public/storage ]; then
    ln -s /var/www/html/storage/app/public public/storage
fi

# php-fpm harus tetap root (master menurunkan hak ke www-data sendiri). Proses lain
# (horizon, scheduler, artisan) dijalankan sebagai www-data agar berkas yang dibuat bisa ditulis FPM.
if [ "$1" = "php-fpm" ]; then
    exec "$@"
fi

exec runuser -u www-data -- "$@"
