# Changelog

Semua perubahan penting pada proyek SIMBINTAL dicatat di berkas ini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan [Semantic Versioning](https://semver.org/).

## [1.1.0] - 2026-12-08

### Diperbaiki

- Aturan validasi VAL-01 s.d. VAL-09 memakai tindakan bawaan `KatalogAturan` bila parameter belum diatur (`ParameterAturan::aktif`). Sebelumnya aturan tanpa baris `parameter_aturan` dilewati diam-diam sampai Admin menekan "Buat parameter bawaan", termasuk cek blokir saat kunci nominatif.
- Usulan yang diajukan ulang setelah revisi kembali ke verifikator jenjang sebelumnya: revisi dari Camat/MUI Kecamatan ke Kasi PMD (Diajukan Desa, BPMN ◇04.4→04.1), revisi dari MUI Kabupaten ke Tim Kesra (Direkomendasikan Kecamatan, BPMN ◇05.5→05.3).
- Klarifikasi kabupaten mengembalikan usulan langsung ke Kasi PMD (Diajukan Desa, BPMN 05.2) tanpa lewat pemohon dan tanpa membuka lagi rekap kecamatan. Kasi PMD, Camat, dan MUI Kecamatan memutus usulan klarifikasi selama masa klarifikasi. Sebelumnya satu klarifikasi membekukan validasi semua usulan lain dari kecamatan itu dan macet setelah batas jadwal kecamatan.
- Hak akses tambahan R6 (kelola akun, edit konten, terbitkan konten, lihat audit) dilepas dari peran `admin_kesra` dan menjadi izin langsung yang dapat dicabut per pengguna. Migrasi memberi Admin Kesra yang sudah ada keempat hak itu; `akun:buat-admin` dan `AplikasiDemoSeeder` memberi admin pertama/demo; ganti peran dari Admin Kesra mencabut izin langsung.
- Syarat kunci daftar nominatif tidak lagi gugur karena pemohon menyimpan draf atau revisi (usulan Draf dan Perlu Revisi tidak dihitung).
- NIK tersamar di halaman detail verifikasi kecamatan dan kabupaten serta di PDF surat pengantar dan berita acara. Unduhan surat pengantar dan berita acara tercatat di jejak audit.

### Keamanan

- `TRUSTED_PROXIES` (`config/trustedproxy.php`) untuk TLS yang diakhiri di proxy, agar HSTS terkirim dan URL dibangkitkan dengan `https://`.
- Pencabutan sesi berlaku di semua driver sesi: `users.versi_sesi` naik setiap `CabutSesi` (ganti peran, nonaktifkan, atur ulang sandi) dan `PastikanAkunAktif` menolak sesi dengan versi lama. Sebelumnya hanya efektif di driver database, padahal produksi memakai Redis.
- Panel `/admin` memakai `SecurityHeaders` dan `PastikanAkunAktif`; sebelumnya tumpukan middleware Filament tidak memuat keduanya.
- Kirim ulang OTP paling banyak 3 kali per jam.
- Akun terkunci sementara setelah 10 kegagalan masuk (sandi atau 2FA) dalam 15 menit dari alamat mana pun; terbuka setelah jeda atau atur ulang sandi.
- Hapus media permanen tercatat di jejak audit; berkas dihapus setelah baris basis data terhapus.
- Pendaftaran menolak NIK yang tidak berawalan 3603 (BPMN 08.2).

### Diubah

- Mesin validasi menyimpan hasil semua aturan dengan satu upsert dan tidak memuat ulang data yang sama per aturan: 22 menjadi 10 kueri per usulan; validasi massal sekitar 3,5 kali lebih sedikit kueri.
- nginx mengompres aset Vite di `/build/` (CSS tema admin 722 kB menjadi 76 kB); HTML tidak dikompres (BREACH).
- OPcache image PHP disetel untuk ukuran aplikasi (256 MB, 32.531 berkas).
- Retensi terjadwal: `notifikasi:bersihkan` (12 bulan), `queue:prune-failed` (30 hari), `auth:clear-resets`, `sanctum:prune-expired`.
- Dokumentasi: `TRUSTED_PROXIES` dan langkah `php artisan optimize` setelah deploy di `docs/OPERASIONAL.md`.

## [1.0.1] - 2026-12-08

### Diperbaiki

- Menyimpan kode pemulihan 2FA akun demo (`admin_kesra@demo.test` dan `mui_kabupaten@demo.test`) menggunakan `AppAuthentication::saveRecoveryCodes()` agar ter-hash sesuai algoritma `HASH_DRIVER` (Argon2id/Bcrypt) pada `database/seeders/AplikasiDemoSeeder.php`. Sebelumnya kode pemulihan tersimpan dalam teks polos sehingga input non-6-digit di `/masuk/dua-faktor` memicu `RuntimeException` (HTTP 500) saat `Hash::check()`.
- Menambahkan tes regresi Pest pada `tests/Feature/MasukDanDaftarWebTest.php` untuk memastikan kode pemulihan 2FA akun demo tersimpan ter-hash dan input non-6-digit ditolak dengan galat validasi `kode` (bukan HTTP 500).

## [1.0.0] - 2026-12-06

### Ditambahkan

- Rilis awal SIMBINTAL Tahap 1 (E0–E13): website publik & CMS Filament (`/admin`), pendaftaran mandiri pemohon (NIK terenkripsi + blind index HMAC + OTP surel), RBAC 8 peran & cakupan wilayah (`WilayahScope`), 2FA TOTP untuk peran kabupaten, formulir usulan & mesin validasi (`VAL-01..09`), verifikasi berjenjang (desa, kecamatan, kabupaten), kunci nominatif, pembuatan draf SK (DOCX/XLSX/PDF via Gotenberg), notifikasi, jejak audit append-only, laporan & ekspor, API nominatif v1 (Sanctum + Scramble), dan cadangan terenkripsi harian.
- Revamp UI tema magenta Pemkab Tangerang, font Poppins & Inter, dan logo Tangerang Gemilang.
