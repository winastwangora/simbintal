# Changelog

Semua perubahan penting pada proyek SIMBINTAL dicatat di berkas ini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan [Semantic Versioning](https://semver.org/).

## [1.0.1] - 2026-12-08

### Diperbaiki

- Menyimpan kode pemulihan 2FA akun demo (`admin_kesra@demo.test` dan `mui_kabupaten@demo.test`) menggunakan `AppAuthentication::saveRecoveryCodes()` agar ter-hash sesuai algoritma `HASH_DRIVER` (Argon2id/Bcrypt) pada `database/seeders/AplikasiDemoSeeder.php`. Sebelumnya kode pemulihan tersimpan dalam teks polos sehingga input non-6-digit di `/masuk/dua-faktor` memicu `RuntimeException` (HTTP 500) saat `Hash::check()`.
- Menambahkan tes regresi Pest pada `tests/Feature/MasukDanDaftarWebTest.php` untuk memastikan kode pemulihan 2FA akun demo tersimpan ter-hash dan input non-6-digit ditolak dengan galat validasi `kode` (bukan HTTP 500).

## [1.0.0] - 2026-12-06

### Ditambahkan

- Rilis awal SIMBINTAL Tahap 1 (E0–E13): website publik & CMS Filament (`/admin`), pendaftaran mandiri pemohon (NIK terenkripsi + blind index HMAC + OTP surel), RBAC 8 peran & cakupan wilayah (`WilayahScope`), 2FA TOTP untuk peran kabupaten, formulir usulan & mesin validasi (`VAL-01..09`), verifikasi berjenjang (desa, kecamatan, kabupaten), kunci nominatif, pembuatan draf SK (DOCX/XLSX/PDF via Gotenberg), notifikasi, jejak audit append-only, laporan & ekspor, API nominatif v1 (Sanctum + Scramble), dan cadangan terenkripsi harian.
- Revamp UI tema magenta Pemkab Tangerang, font Poppins & Inter, dan logo Tangerang Gemilang.
