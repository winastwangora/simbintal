# SIMBINTAL

Website Bagian Kesejahteraan Rakyat dan Web SIMBINTAL Tahap 1, Sekretariat Daerah Kabupaten Tangerang (Kode RUP 64305061, TA 2026).

SIMBINTAL melayani pengajuan insentif Guru Ngaji dan Petugas Pemulasaran Jenazah secara daring, dari pendaftaran hingga penetapan keputusan.

## Fitur utama

- **Website publik:**
  - Beranda, profil, program, layanan, berita, agenda, galeri, unduhan.
  - Pencarian.
  - CMS di `/admin`.
- **Akun:**
  - Pendaftaran mandiri pemohon (NIK terenkripsi, OTP surel).
  - Akun petugas per peran.
  - 2FA TOTP untuk peran kabupaten.
- **Alur usulan:**
  - Pemohon mengisi usulan.
  - Validasi otomatis.
  - Verifikasi desa (kuota, surat pengantar).
  - Kecamatan (rekomendasi camat dan MUI, berita acara).
  - Validasi Kesra dan persetujuan MUI kabupaten.
  - Nominatif terkunci.
  - Draf SK (DOCX, XLSX, PDF).
- **Pendukung:**
  - Pemberitahuan dalam aplikasi.
  - Jejak audit append-only.
  - Laporan dan ekspor XLSX/CSV.
  - Dasbor pimpinan.
  - API nominatif (Sanctum).
  - Cadangan terenkripsi harian.

## Peran

| Tingkat | Peran |
|---|---|
| Desa | Operator desa/kelurahan |
| Kecamatan | Kasi PMD, Camat, MUI kecamatan |
| Kabupaten | Admin Kesra, MUI kabupaten, Pimpinan |
| Publik | Pemohon |

## Stack

- PHP 8.4+, Laravel 13, Filament 5, Livewire 4, Tailwind 4, Vite, Pest.
- Produksi lewat Docker Compose: nginx, app, horizon, scheduler, redis, mysql, gotenberg.

## Mulai cepat

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan db:seed --class=PermissionSeeder
php artisan db:seed --class=WilayahKabTangerangSeeder
php artisan storage:link && npm run build
php artisan serve
```

Isi `BLIND_INDEX_KEY` dan `BACKUP_KEY` di `.env`. Langkah lengkap, data demo, dan akun uji ada di [docs/HANDOVER.md](docs/HANDOVER.md).

## Pemeriksaan

```bash
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
php artisan test --parallel
```

QA browser: `npm run qa:web` (website publik) dan `npm run qa:app` (aplikasi per peran).

## Dokumentasi

- [docs/HANDOVER.md](docs/HANDOVER.md): status proyek, struktur kode, konvensi, celah.
- [docs/OPERASIONAL.md](docs/OPERASIONAL.md): cadangan, hardening, surel dan Horizon, uji beban, API.
- [docs/RENCANA-PENGEMBANGAN.md](docs/RENCANA-PENGEMBANGAN.md): rencana sprint Tahap 1.
- Rancangan Tahap 1 (PDF) di `docs/`: arsitektur UML/flowchart, proses bisnis BPMN, UI/UX, basis data.
