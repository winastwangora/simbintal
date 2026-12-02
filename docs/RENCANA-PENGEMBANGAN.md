# Rencana Pengembangan SIMBINTAL Tahap 1

Rujukan: PRD SIMBINTAL Laravel v1.0 (2 Des 2026), PSRD v1.4. Durasi 45 hari kalender sejak SPMK.

**Prinsip urutan:** web publik/landing page dulu, sistem informasi belakang menyusul. Fondasi dan auth admin minimum dibangun hanya sebatas yang dibutuhkan CMS.

## 1. Perubahan Urutan vs PRD Bagian 17

| Sprint | PRD asli | Rencana ini |
|---|---|---|
| S0 (1–7) | Analisis, fondasi | Fondasi + auth admin minimum + desain visual publik |
| S1 (8–14) | Auth, RBAC, master data | **Website publik (E3) + CMS (E4)**, rilis staging |
| S2 (15–21) | Web publik, CMS, pendaftaran | Auth penuh (E1), master data (E2), pendaftaran mandiri (E5) |
| S3 (22–28) | Usulan, validasi, desa | Sama (E6, E7, E8) |
| S4 (29–35) | Kecamatan, kabupaten, SK | Sama (E9, E10, E11) |
| S5 (36–42) | Laporan, API, keamanan, UAT | Sama (E12, E13) |
| S6 (43–45) | Perbaikan, BAST | Sama |

Dampak: Laporan Pendahuluan hari 14 sudah membawa website publik jalan di staging (bukti progres nyata). Beban S2 naik; dikompensasi dengan menarik RBAC dasar, audit dasar, dan `WilayahScope` kerangka ke S0.

## 2. Graf Ketergantungan

```
E0 Fondasi
 └─ E1a Auth admin minimum (login, 2FA admin, role seeder, audit dasar)
     ├─ E4 CMS ──> E3 Website publik          [S0–S1]
     └─ E1b Auth penuh + E2 Master data        [S2]
          └─ E5 Pendaftaran mandiri            [S2]
               └─ E6 Usulan + E7 Validasi      [S3]
                    └─ E8 Desa                 [S3]
                         └─ E9 Kecamatan       [S4]
                              └─ E10 Kabupaten/Nominatif
                                   └─ E11 Draf SK
E12 Notifikasi/Audit/Laporan/API  (bertahap S2–S5)
E13 Keamanan/Backup/Deploy        (bertahap S0–S5)
```

## 3. Rincian Sprint

### S0 — Hari 1–7: Fondasi + Auth Admin Minimum

| Tugas | Rujukan | Keluaran |
|---|---|---|
| Spike kompatibilitas PHP 8.5 / Laravel 13 / Filament 5 / Livewire 4 / paket spatie | Risiko #1 | Versi terkunci; keputusan fallback PHP 8.4 |
| Kerangka proyek, struktur `app/Modules/*`, `ModuleServiceProvider` | US-0.1, PRD 5.2 | Repo jalan |
| Docker Compose: nginx, app, horizon, scheduler, redis, mysql, gotenberg | US-0.1 | `docker compose up` OK |
| CI: Pint, Larastan L6, Pest, Pest Arch, `composer audit`, `npm audit` | US-0.2 | Pipeline hijau |
| Fortify login + 2FA TOTP wajib R6/R7; `PermissionSeeder` 8 role | US-1.1, US-1.2 | Admin Kesra bisa masuk `/admin` |
| Tabel `audit_log` append-only + trigger DB + observer dasar | NAL-03 | DoD #4 terpenuhi sejak awal |
| Middleware header keamanan, HTTPS, sesi redis | SEC-02, SEC-07 | |
| Design system Tailwind 4: identitas visual Pemkab Tangerang, komponen dasar, layout publik | NFR-02, NFR-03 | Prototipe UI publik (Figma/HTML) disetujui PPTK |
| SRS, SDD, ERD awal | Dokumen | |

Tidak dikerjakan di S0: wilayah scope penuh, master data, pendaftaran.

### S1 — Hari 8–14: Website Publik + CMS (FOKUS UTAMA)

**E4 CMS (Filament `/admin`)**

| US | Isi | Catatan |
|---|---|---|
| US-4.1 | Konten 7 tipe, status `draf → menunggu_tinjauan` | Enum `StatusKonten`, HTML Purifier saat simpan |
| US-4.2 | Terbit langsung / terjadwal, command `konten:terbitkan-terjadwal` | Scheduler tiap menit |
| US-4.3 | Turunkan konten + alasan, pulihkan | |
| US-4.4 | `konten_versi` tiap simpan; pulih = versi baru | |
| US-4.5 | Pratinjau desktop/ponsel via signed URL | |
| US-4.6 | `cms.alur_terbit` satu/dua tingkat | Permission `edit-konten`, `terbitkan-konten` |
| US-4.7 | Menu 2 level, pustaka media (medialibrary, WebP + `srcset`) | |

**E3 Website publik (Blade + Tailwind)**

| US | Isi | Catatan |
|---|---|---|
| US-3.1 | `/`, `/profil`, `/program`, `/layanan`, `/berita`, `/agenda`, `/galeri`, `/unduhan` | Meta, Open Graph, SSR |
| US-3.2 | Tombol Daftar/Masuk SIMBINTAL di header + beranda; halaman Layanan berisi syarat & panduan | Tombol arahkan ke halaman "Pendaftaran segera dibuka" sampai E5 rilis (flag `simbintal.pendaftaran_aktif`) |
| US-3.3 | `/cari` Scout driver database, FULLTEXT `(judul, isi)`, hanya `terbit` | |
| US-3.4 | Lighthouse mobile Perf ≥ 80, A11y ≥ 90, LCP < 2,5 s | Lighthouse CI di pipeline |
| — | Cache halaman Redis, invalidasi event `KontenDiterbitkan`, `KontenDiturunkan`, `MenuDiubah` | |
| — | Sitemap, robots, halaman 404/500 | |

**Tonggak hari 14:** website publik + CMS di staging, konten awal diisi tim Kesra, Laporan Pendahuluan, demo PPTK. Pelatihan CMS singkat untuk admin (persiapan G4).

### S2 — Hari 15–21: Auth Penuh, Master Data, Pendaftaran Mandiri

| Epik | US | Isi utama |
|---|---|---|
| E1b | US-1.3–1.7 | Akun petugas + aktivasi 72 jam sekali pakai; nonaktif + cabut sesi/token; larangan ubah hak sendiri; `WilayahScope` (404 lintas wilayah); laporan tinjauan akses |
| E2 | US-2.1–2.6 | Wilayah 29 kec / 246 desa / 28 kel; tahun anggaran aktif tunggal; kuota (default 12 GN, `null` = tak terbatas PJ); nominal; `parameter_aturan`; jadwal; impor XLSX via job |
| E0 | US-0.3 | `DemoSeeder` sintetis (500 usulan dibuat saat E6 siap) |
| E5 | US-5.1–5.5 | `/daftar`, NIK `nik_hmac` unik, OTP surel via `OtpChannel`, draf saat `menunggu_verifikasi`, verifikasi akun oleh operator desa, operator desa ditolak 403 untuk buat akun |
| E12 | US-12.1 (dasar) | Notifikasi `database` + `mail` di antrean `notifikasi` |

Akhir S2: flag `pendaftaran_aktif` dapat dinyalakan di staging; tombol landing page tersambung ke `/daftar`.

### S3 — Hari 22–28: Usulan, Validasi, Verifikasi Desa

| Epik | Isi utama |
|---|---|
| E6 | Formulir per program, 5 berkas (kompresi klien 1.600 px, ≤ 2 MB, magic bytes, disk private), autosave debounce + `localStorage`, pernyataan berversi, kirim, linimasa status |
| E7 | `AturanValidasi` + `MesinValidasi`, VAL-01..09, `usulan_nik_unik`, hasil per tahap, panel hasil, job `ValidasiMassal` chunk 500 |
| E8 | Daftar usulan desa, pemilihan kuota dengan `lockForUpdate`, surat pengantar PDF (Gotenberg), ajukan ke kecamatan, `TutupPemilihanDesa` |
| State machine | `StatusUsulan::bolehMenjadi()` + dataset Pest seluruh transisi (sah dan tidak sah) |
| Uji | Konkurensi kuota 20 proses / kuota 12; NIK ganda paralel |

**Tonggak hari 28:** Laporan Antara, demo alur pemohon → desa.

### S4 — Hari 29–35: Kecamatan, Kabupaten, Nominatif, Draf SK

| Epik | Isi utama |
|---|---|
| E9 | Keputusan Kasi PMD; rekomendasi Camat + MUI kec (keduanya wajib); tutup rekap; Berita Acara PDF + unggah TTD; pratinjau berkas temporary URL 5 menit |
| E10 | Validasi Kesra per/ massal; persetujuan MUI kab; kunci nominatif (syarat validasi massal terbaru); buka kunci + alasan + tandai SK usang; klarifikasi dalam jadwal |
| E11 | Templat DOCX/XLSX berversi (Filament), job `GenerateDrafSk` DOCX/XLSX/PDF < 2 menit, NIK tersamar 6+4, versi draf, unggah SK TTD → `sk_ditetapkan` |

### S5 — Hari 36–42: Laporan, API, Keamanan, UAT

| Epik | Isi utama |
|---|---|
| E12 | Penelusuran audit (Filament, baca saja), rekap + ekspor XLSX/CSV (job > 5.000 baris), dasbor pimpinan, API v1 Sanctum + Scramble `/api/docs` |
| E13 | Backup harian + retensi 30 hari + uji pemulihan; uji beban k6 300 pengguna; axe-core; audit dependensi; hardening staging |
| UAT | Skenario per peran, Berita Acara UAT, pelatihan per peran |

### S6 — Hari 43–45: Stabilisasi dan Serah Terima

Perbaikan temuan UAT, manual pengguna, dokumentasi konfigurasi dan rotasi kunci, laporan pengujian, paket serah terima (PRD 19), **BAST**.

## 4. Rilis Bertahap di Staging

| Rilis | Hari | Isi | Pengguna |
|---|---|---|---|
| R-0 | 14 | Website publik + CMS | Publik, Admin Kesra |
| R-1 | 21 | + Pendaftaran akun mandiri, verifikasi akun | + Pemohon, operator desa |
| R-2 | 28 | + Usulan, validasi, verifikasi desa | + Pemohon, operator desa |
| R-3 | 35 | + Kecamatan, kabupaten, nominatif, SK | Seluruh peran |
| R-4 | 42 | + Laporan, API, hardening | UAT |

Data staging tetap sintetis sampai UAT disetujui (SEC-10).

## 5. Keputusan yang Dibutuhkan dari PPK/PPTK (urut tenggat)

| Isu | Dibutuhkan paling lambat | Alasan |
|---|---|---|
| Identitas visual, logo, konten awal profil/program | Hari 5 | Blok S1 |
| O-01 Server staging + subdomain | Hari 12 | Rilis R-0 |
| MySQL 9.7 vs 8.4 | Hari 3 | Fondasi |
| O-12 Kanal OTP | Hari 15 | E5 |
| O-14 Kontak bersama | Hari 15 | Constraint unik |
| O-07 Batas ukuran berkas, O-06 nominal, O-08 kuota PJ | Hari 22 | E6, E2 |
| O-05 Penyamaran NIK + templat SK Bagian Hukum | Hari 29 | E11 |
| O-10 Tanda tangan basah/elektronik | Hari 29 | E9, E11 |

## 6. Risiko Khusus Urutan Ini

| Risiko | Mitigasi |
|---|---|
| S2 terlalu padat (E1b + E2 + E5) | RBAC, audit, scope kerangka dikerjakan di S0; impor XLSX (US-2.6) boleh geser ke S3 |
| Konten publik belum siap dari Kesra di hari 14 | Konten contoh sementara; CMS sudah memungkinkan Kesra mengisi mandiri |
| Tombol Daftar tampil sebelum sistem siap | Feature flag + halaman "segera dibuka" |
| Skema konten berubah setelah publik rilis | Migrasi aditif saja; tidak ada drop kolom setelah R-0 |

## 7. Definition of Done

Mengikuti PRD Bagian 18 tanpa perubahan, berlaku sejak S0.
