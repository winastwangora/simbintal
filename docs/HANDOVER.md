# Handover SIMBINTAL Tahap 1

Status per 8 Desember 2026. Dokumen ini untuk pengembang yang melanjutkan proyek. Riwayat perubahan: [CHANGELOG.md](../CHANGELOG.md).

SIMBINTAL: sistem pengajuan insentif Guru Ngaji dan Petugas Pemulasaran Jenazah, Bagian Kesra Setda Kabupaten Tangerang. Alur: website publik → pendaftaran akun pemohon → usulan → verifikasi desa → kecamatan → validasi kabupaten/nominatif → draf SK.

## 1. Ringkasan status

| Bagian | Status |
|---|---|
| E0–E13 (fondasi s.d. keamanan/cadangan) | Selesai di kode, teruji otomatis |
| Revamp UI (tema magenta Pemkab, Poppins, logo Tangerang Gemilang) | Selesai: publik, /app, auth, panel admin |
| CI GitHub Actions (`test`, `qa-web`, `docker`) | Hijau pada commit terakhir |
| Uji | 728 tes Pest lulus; Larastan level 6 tanpa ignore; Pint; `qa:app` dan `qa:web` lolos |
| Sisa Tahap 1 (S6) | UAT, manual pengguna, laporan pengujian, BAST, serta celah di bagian 8 |

Rencana sprint dan keputusan PPK/PPTK: [RENCANA-PENGEMBANGAN.md](RENCANA-PENGEMBANGAN.md). Operasional (cadangan, hardening, surel dan Horizon, k6, API, QA): [OPERASIONAL.md](OPERASIONAL.md).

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
- Panel admin punya menu "Akun petugas" dan "Akun pemohon" (jumlah per status, daftar, detail, nonaktifkan/aktifkan, kirim ulang OTP, ubah surel/ponsel, tautan atur ulang sandi, cabut sesi, hapus akun yang masih menunggu OTP; butuh hak "kelola akun"). Menurut dokumen feedback: Admin perlu mengelola akun pemohon dan mengetahui jumlahnya (QA No. 6). Menurut dokumen feedback: pemohon yang belum verifikasi kontak (menunggu OTP) harus dapat mengatur ulang sandi, dan Admin dapat menghapus akun yang macet agar pemohon bisa mendaftar ulang (QA No. 8); akun lain tetap hanya dinonaktifkan. Verifikasi akun pemohon tetap oleh operator desa.
- Status usulan: enum `StatusUsulan` dengan `bolehMenjadi()`; transisi sah dan tidak sah diuji dataset Pest.
  - Pengajuan ulang setelah revisi kembali ke verifikator jenjang sebelumnya (`StatusUsulan::tujuanSetelahRevisi()`).
  - Klarifikasi kabupaten mengembalikan usulan ke Diajukan Desa tanpa membuka rekap; kecamatan memutusnya selama masa klarifikasi (`KonteksKecamatan::pastikanBisaDiputuskan()`).
- Aturan validasi tanpa baris parameter memakai tindakan dan nilai bawaan `KatalogAturan`; baris parameter dari Admin (termasuk nonaktif) didahulukan. Parameter bawaan dibuat otomatis saat tahun anggaran dibuat atau diaktifkan. Menurut dokumen feedback: halaman parameter harus menampilkan aturan yang berlaku (QA No. 4).
  - VAL-06 syarat Guru Ngaji (nilai `lama_mengajar_min`, `murid_min`; bawaan 1 tahun dan 10 murid, blokir) dan VAL-09 kelengkapan lima berkas mengikuti Rancangan UI/UX v1.2.
  - VAL-07 (bukan Ketua RT/RW, khusus Pemulasaran) dan VAL-08 (tidak menerima bantuan sejenis) memeriksa pernyataan `JenisPernyataan::untuk($program)`; hasilnya perlu diperiksa verifikator.
- Desa dapat mengembalikan usulan Dikirim ke pemohon (BPMN 03.2, `KembalikanUsulanDesa`); revisi desa yang tidak diajukan ulang ditutup bersama pemilihan desa.
- Notifikasi lonceng lewat `Pemberitahuan` (Notifikasi/Support). Aksi massal memanggil `UbahStatusUsulan` dengan `$massal = true` dan mengirim satu ringkasan.
- Pengaturan (jadwal, kuota, nominal, parameter) untuk tahun anggaran sebelum tahun aktif terkunci (`TahunAnggaran::pastikanBisaDiatur`). Batas akhir jadwal antartahap harus berurutan (`TahapJadwal::sebelumnya`).
- Content-Security-Policy dipasang `SecurityHeaders` untuk situs publik dan /app (tanpa skrip inline; konfirmasi lewat atribut `data-konfirmasi`). /admin, Horizon, dan dokumentasi API dikecualikan.
- Tampilan:
  - Publik: `resources/views/public` (layout, partials header/footer/logo).
  - Aplikasi: `resources/views/app` (layout + komponen `x-app.*`).
  - Autentikasi: `resources/views/auth` (komponen `x-auth.kartu`).
  - Tema Filament: `resources/css/filament/admin/theme.css`.
- Token warna di `resources/css/app.css`: `brand-*` magenta #a72583, `aksen-*` (navy #0c226f untuk fokus).
- Logo:
  - `public/images/logo-tangerang-gemilang.png`: header, /app, auth, admin.
  - `public/images/logo-kab-tangerang.*` (lambang): footer dan header publik (kiri nama instansi). Menurut dokumen feedback: lambang Kab. Tangerang di sebelah kiri teks "Pemerintah Kabupaten Tangerang" pada header (QA No. 7).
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
| `MAIL_*` | SMTP untuk OTP pendaftaran, aktivasi, atur ulang sandi, dan notifikasi; `log` = surel tidak terkirim. Butuh Horizon berjalan (lihat OPERASIONAL.md) |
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
- Prosedur rotasi `BLIND_INDEX_KEY`.
- Cadangan ke penyimpanan jarak jauh.
- `npm run qa:app` belum masuk CI.
- Mode gelap panel admin dimatikan; CSS tema admin sekitar 722 kB (76 kB setelah gzip nginx; sebagian besar bawaan Filament).
- Revisi dari Kasi PMD masih kembali ke Kasi, belum ke desa seperti BPMN 04.2, karena surat pengantar dan kuota desa sudah terkunci saat usulan diajukan. Perlu desain bersama. Desa sudah dapat mengembalikan usulan ke pemohon sebelum diajukan (BPMN 03.2); desa belum dapat menolak usulan (BPMN tidak memintanya).
- Perlu konfirmasi Kesra:
  - Teks dua pernyataan baru (bukan Ketua RT/RW, tidak menerima bantuan sejenis).
  - Templat impor penerima tahun lalu (`tahun, program, nik, nama, kode_desa, nominal`) dibuat sendiri karena templat baku BPMN 01.3 tidak ada di repo; cocokkan dengan contoh data Kesra.
- Validasi kabupaten massal tetap ada: PRD US-10.1 membolehkan, Rancangan UI hal. 27 melarang. Perlu keputusan PPTK.
- Usulan yang sudah dikirim sebelum dua pernyataan baru berlaku akan ditandai VAL-07/VAL-08 saat validasi massal (tidak memblokir).
- Impor wilayah tetap sekali coba (`ImporWilayahJob::$tries = 1`); job antrean berat lain mencoba ulang 3 kali.
- Ikon situs 180 px (sumber logo kecil); butuh logo resolusi tinggi/SVG untuk ikon PWA 512 px.

Dokumen S6: manual pengguna per peran, laporan pengujian, Berita Acara UAT, paket serah terima, BAST.

## 9. Catatan alat

- `CLAUDE.md`/`AGENTS.md` berisi instruksi bootstrap Laravel Boost (belum dipasang).
- Skrip QA di `scripts/qa`; skrip uji beban k6 di `scripts/k6`.
