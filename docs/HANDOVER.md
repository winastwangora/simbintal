# Handover SIMBINTAL Tahap 1

Status per 8 Desember 2026. Dokumen ini untuk pengembang yang melanjutkan proyek. Riwayat perubahan: [CHANGELOG.md](../CHANGELOG.md).

SIMBINTAL: sistem pengajuan insentif Guru Ngaji dan Petugas Pemulasaran Jenazah, Bagian Kesra Setda Kabupaten Tangerang. Alur: website publik → pendaftaran akun pemohon → usulan → verifikasi desa → kecamatan → validasi kabupaten/nominatif → draf SK.

## 1. Ringkasan status

| Bagian | Status |
|---|---|
| E0–E13 (fondasi s.d. keamanan/cadangan) | Selesai di kode, teruji otomatis |
| Revamp UI (tema magenta Pemkab, Poppins, logo Tangerang Gemilang) | Selesai: publik, /app, auth, panel admin |
| CI GitHub Actions (`test`, `qa-web`, `docker`) | Hijau pada commit terakhir |
| Uji | 696 tes Pest lulus; Larastan level 6 tanpa ignore; Pint; `qa:app` dan `qa:web` lolos |
| Sisa Tahap 1 (S6) | UAT, manual pengguna, laporan pengujian, BAST, serta celah di bagian 8 |

Rencana sprint dan keputusan PPK/PPTK: [RENCANA-PENGEMBANGAN.md](RENCANA-PENGEMBANGAN.md). Operasional (cadangan, hardening, k6, API, QA): [OPERASIONAL.md](OPERASIONAL.md).

Dokumen rancangan (sumber kebenaran desain):

- `Rancangan-Arsitektur-UML-Flowchart-SIMBINTAL-Tahap1-v1.3.pdf`
- `Rancangan-Proses-Bisnis-BPMN-SIMBINTAL-Tahap1-v1.3.pdf`
- `Rancangan-UI-UX-SIMBINTAL-Tahap1-v1.2.pdf`
- `Rancangan-Basis-Data-SIMBINTAL-Tahap1-v1.1.pdf`

## 2. Stack

- PHP 8.4/8.5, Laravel 13, Filament 5 (`/admin`), Livewire 4, Tailwind 4 + Vite, Pest.
- Paket utama: spatie/laravel-permission, Sanctum, Horizon, Scramble (`/api/docs`), PhpSpreadsheet, PhpWord, Intervention Image.
- Produksi (docker-compose): nginx, app, horizon, scheduler, redis, mysql, gotenberg (PDF).
- Lokal: SQLite, antrean `database`.

## 3. Menjalankan lokal

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate
php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'   # isi BLIND_INDEX_KEY dan BACKUP_KEY (berbeda)
touch database/database.sqlite && php artisan migrate
php artisan db:seed --class=PermissionSeeder        # peran dan izin
php artisan db:seed --class=WilayahKabTangerangSeeder   # 29 kecamatan, 274 desa/kelurahan
php artisan storage:link
npm run build    # atau: composer run dev
php artisan serve
```

`DatabaseSeeder` bawaan hanya membuat satu user uji; jalankan seeder di atas secara eksplisit.

Data demo:

- `php artisan db:seed --class=KontenDemoSeeder`: konten website. Seeder ini tidak berpenjaga production; jangan jalankan di production.
- `php artisan db:seed --class=AplikasiDemoSeeder` (ditolak di production): satu kecamatan/desa contoh, jadwal, kuota, akun per peran `{peran}@demo.test` dan pemohon `pemohon{n}@demo.test`. Sandi `KataSandi123!`. Rahasia TOTP demo `JBSWY3DPEHPK3PXP` (Admin Kesra dan MUI Kabupaten wajib 2FA).

`SIMBINTAL_PENDAFTARAN_AKTIF=true` untuk membuka `/daftar`.

## 4. Struktur kode

- `app/Modules/*`: modul per domain, masing-masing berisi Models, Enums, Http, Filament, Support, Jobs:
  - Akun, Audit, Cadangan, Konten
  - Laporan, Nominatif, Notifikasi, Sk
  - Usulan, Validasi, Verifikasi, Wilayah
- `app/Filament`: panel admin (widget, dukungan); resource per modul ada di `app/Modules/*/Filament`.
- Peran (`PeranPetugas`): operator_desa (desa), kasi_kecamatan/camat/mui_kecamatan (kecamatan), admin_kesra/mui_kabupaten/pimpinan (kabupaten), plus pemohon. Akses wilayah lewat `WilayahScope` (lintas wilayah = 404).
- Hak akses tambahan R6 (`PeranPetugas::HAK_TAMBAHAN`: kelola akun, edit konten, terbitkan konten, lihat audit) adalah izin langsung per pengguna, bukan bagian peran `admin_kesra`. Diatur lewat aksi "Hak akses tambahan" di panel; `akun:buat-admin` memberi admin pertama keempatnya.
- Status usulan: enum `StatusUsulan` dengan `bolehMenjadi()`; transisi sah dan tidak sah diuji dataset Pest.
  - Pengajuan ulang setelah revisi kembali ke verifikator jenjang sebelumnya (`StatusUsulan::tujuanSetelahRevisi()`).
  - Klarifikasi kabupaten mengembalikan usulan ke Diajukan Desa tanpa membuka rekap; kecamatan memutusnya selama masa klarifikasi (`KonteksKecamatan::pastikanBisaDiputuskan()`).
- Aturan validasi tanpa baris parameter memakai tindakan bawaan `KatalogAturan`; baris parameter dari Admin (termasuk nonaktif) didahulukan.
- Tampilan:
  - Publik: `resources/views/public` (layout, partials header/footer/logo).
  - Aplikasi: `resources/views/app` (layout + komponen `x-app.*`).
  - Autentikasi: `resources/views/auth` (komponen `x-auth.kartu`).
  - Tema Filament: `resources/css/filament/admin/theme.css`.
- Token warna di `resources/css/app.css`: `brand-*` magenta #a72583, `aksen-*` (navy #0c226f untuk fokus).
- Logo:
  - `public/images/logo-tangerang-gemilang.png`: header, /app, auth, admin.
  - `public/images/logo-kab-tangerang.*` (lambang): footer saja.
  - Ikon situs: `public/favicon.png` dan `public/apple-touch-icon.png`.

## 5. Konvensi

- Nama domain berbahasa Indonesia (kelas, metode, kolom, teks UI).
- Setiap perubahan disertai tes Pest. Ubah kode sementara untuk memastikan tes yang baru ditulis memang gagal, lalu kembalikan.
- Sebelum commit:

  ```bash
  vendor/bin/pint --test
  vendor/bin/phpstan analyse --memory-limit=1G
  php artisan test --parallel
  npm run build
  ```

- Aksesibilitas target WCAG 2.2 AA dan tampilan 360 px. Jalankan `npm run qa:web` (publik) dan `npm run qa:app` (aplikasi; lihat OPERASIONAL.md).
- Migrasi aditif saja setelah rilis; jangan drop kolom.
- Jangan commit `.env`/`.env.bak` atau kunci apa pun.

## 6. Git dan alur kerja

- `main` adalah branch default (dibuat dari `claude/beautiful-clarke-f68109` pada 6 Desember 2026).
- Buat branch fitur dari `main`, lalu buka PR ke `main`. CI berjalan pada setiap push dan pada PR ke `main`.
- Ada branch Dependabot (GitHub Actions) yang belum ditinjau.

## 7. Kunci dan konfigurasi sensitif

| Kunci | Catatan |
|---|---|
| `APP_KEY` | Mengenkripsi data; berubah = data terenkripsi tak terbaca |
| `BLIND_INDEX_KEY` | Indeks pencarian NIK/KK; berubah = pencarian tidak cocok (belum ada prosedur rotasi) |
| `BACKUP_KEY` | Membuka cadangan; hilang = cadangan tak bisa dipulihkan |
| `TRUSTED_PROXIES` | IP/CIDR proxy TLS di depan nginx; tanpa ini HSTS tidak terkirim dan URL memakai `http://` (lihat OPERASIONAL.md) |

`php artisan keamanan:periksa` wajib lolos di staging/production.

## 8. Celah dan pekerjaan berikutnya

Belum diverifikasi di lingkungan nyata:

- Latihan pemulihan penuh ke MySQL (dump belum pernah diimpor ulang).
- Uji beban k6 300 pengguna di staging.
- Gotenberg asli (PDF surat/BA/SK; tes memakai tiruan HTTP).
- Konkurensi kuota dan NIK ganda pada MySQL. Kode memakai `lockForUpdate`, tetapi belum ada uji proses paralel (rencana: 20 proses berebut kuota 12).
- Build image Docker penuh di server target (CI hanya build + cek ekstensi).

Belum dibangun / keputusan terbuka:

- OTP SMS/WhatsApp (kini surel saja; menunggu keputusan O-12).
- Content-Security-Policy.
- Prosedur rotasi `BLIND_INDEX_KEY`.
- Cadangan ke penyimpanan jarak jauh.
- `npm run qa:app` belum masuk CI.
- Mode gelap panel admin dimatikan; CSS tema admin sekitar 722 kB (76 kB setelah gzip nginx; sebagian besar bawaan Filament).
- Revisi dari Kasi PMD masih kembali ke Kasi, belum ke desa seperti BPMN 04.2: desa belum bisa mengembalikan atau menolak usulan, dan surat pengantar serta kuota desa sudah terkunci. Perlu desain bersama.
- Nonaktifkan akun petugas tanpa isian alasan (rancangan: `nonaktifkan(alasan)`).
- Notifikasi perubahan status massal (mis. buka kunci nominatif) dikirim per usulan, belum diringkas.
- Lampiran SK bisa bernilai Rp0 bila nominal belum diisi; `BuatDrafSk` dan kunci nominatif belum memeriksa nominal.
- Ikon situs 180 px (sumber logo kecil); butuh logo resolusi tinggi/SVG untuk ikon PWA 512 px.

Dokumen S6: manual pengguna per peran, laporan pengujian, Berita Acara UAT, paket serah terima, BAST.

## 9. Catatan alat

- `CLAUDE.md`/`AGENTS.md` berisi instruksi bootstrap Laravel Boost (belum dipasang).
- Skrip QA di `scripts/qa`; skrip uji beban k6 di `scripts/k6`.
